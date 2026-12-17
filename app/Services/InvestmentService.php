<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Investment;
use App\Models\LedgerTransaction;
use App\Models\Property;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InvestmentService
{
    public function invest(User $user, int $propertyId, int $units): Investment
    {
        if ($units < 1) {
            throw new DomainException('Units must be at least 1.', 422);
        }

        return DB::transaction(function () use ($user, $propertyId, $units) {
            // Ensure wallet row exists prior to locking.
            Wallet::firstOrCreate(
                ['user_id' => $user->id],
                ['balance' => 0]
            );

            // Consistent lock ordering: property first, then wallet, to prevent deadlocks.
            $property = Property::where('id', $propertyId)
                ->lockForUpdate()
                ->firstOrFail();

            $wallet = Wallet::where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $property->isOpen()) {
                throw new DomainException('Property is not open for investment.', 422);
            }

            if ($property->available_units < $units) {
                throw new DomainException('Requested units exceed available units.', 422);
            }

            $totalCost = $units * $property->price_per_unit;

            if ($wallet->balance < $totalCost) {
                throw new DomainException('Insufficient wallet balance.', 422);
            }

            $balanceBefore = $wallet->balance;
            $balanceAfter = $balanceBefore - $totalCost;

            $wallet->update(['balance' => $balanceAfter]);

            $remainingUnits = $property->available_units - $units;
            $property->update([
                'available_units' => $remainingUnits,
                'status' => $remainingUnits === 0 ? Property::STATUS_FUNDED : $property->status,
            ]);

            $reference = 'INV-' . strtoupper((string) Str::ulid());

            $investment = Investment::create([
                'user_id' => $user->id,
                'property_id' => $property->id,
                'units' => $units,
                'price_per_unit' => $property->price_per_unit,
                'total_amount' => $totalCost,
                'reference' => $reference,
                'status' => Investment::STATUS_ACTIVE,
            ]);

            LedgerTransaction::create([
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
                'type' => LedgerTransaction::TYPE_INVESTMENT,
                'amount' => $totalCost,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reference' => $reference,
                'status' => LedgerTransaction::STATUS_COMPLETED,
                'description' => "Invested {$units} unit(s) in {$property->title}",
                'meta' => [
                    'investment_id' => $investment->id,
                    'property_id' => $property->id,
                    'units' => $units,
                    'price_per_unit' => $property->price_per_unit,
                ],
            ]);

            return $investment->load('property');
        });
    }
}
