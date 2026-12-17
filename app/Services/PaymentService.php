<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\LedgerTransaction;
use App\Models\Payment;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Payments\PaymentProviderInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(
        private readonly PaymentProviderInterface $provider,
    ) {}

    /**
     * Initiate a deposit: ensures wallet exists, records a pending Payment
     * with a unique reference, and asks the payment provider for checkout info.
     *
     * @return array{payment: Payment, provider: array<string, mixed>}
     */
    public function initiateDeposit(User $user, int $amountNaira): array
    {
        $reference = 'DEP-' . strtoupper((string) Str::ulid());

        $payment = DB::transaction(function () use ($user, $amountNaira, $reference) {
            $wallet = Wallet::firstOrCreate(
                ['user_id' => $user->id],
                ['balance' => 0]
            );

            return Payment::create([
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
                'reference' => $reference,
                'amount' => $amountNaira,
                'currency' => config('payments.currency', 'NGN'),
                'provider' => $this->provider->name(),
                'status' => Payment::STATUS_PENDING,
            ]);
        });

        $providerData = $this->provider->initiatePayment($user, $amountNaira, $reference);

        $payment->update([
            'metadata' => ['checkout_url' => $providerData['checkout_url'] ?? null],
        ]);

        return [
            'payment' => $payment->fresh(),
            'provider' => $providerData,
        ];
    }

    /**
     * Verify and process an incoming payment webhook idempotently.
     *
     * @param  array<string, mixed>  $payload
     * @return array{payment: Payment, already_processed: bool}
     */
    public function handleWebhook(string $rawPayload, ?string $signature, array $payload): array
    {
        if (! $this->provider->verifyWebhookSignature($rawPayload, $signature)) {
            Log::warning('Payment webhook rejected due to invalid signature.', [
                'provider' => $this->provider->name(),
                'reference' => $this->extractReference($payload),
            ]);

            throw new DomainException('Invalid webhook signature.', 401);
        }

        $reference = $this->extractReference($payload);
        $outcome = $this->resolveOutcome($payload);
        $payloadAmount = data_get($payload, 'data.amount') ?? data_get($payload, 'amount');

        if (! $reference) {
            throw new DomainException('Webhook payload is missing payment reference.', 422);
        }

        if ($outcome === null) {
            throw new DomainException('Unsupported webhook event or status.', 422);
        }

        return DB::transaction(function () use ($reference, $outcome, $payloadAmount) {
            $payment = Payment::where('reference', $reference)
                ->lockForUpdate()
                ->first();

            if (! $payment) {
                Log::warning('Payment webhook received for unknown reference.', [
                    'reference' => $reference,
                ]);

                throw new DomainException('Payment reference not found.', 404);
            }

            // Idempotency guard: if payment was already finalized, never credit or debit again.
            if ($payment->status !== Payment::STATUS_PENDING) {
                Log::info('Duplicate payment webhook safely ignored.', [
                    'reference' => $payment->reference,
                    'status' => $payment->status,
                ]);

                return [
                    'payment' => $payment,
                    'already_processed' => true,
                ];
            }

            if ($payloadAmount !== null && (int) $payloadAmount !== $payment->amount) {
                $payment->update(['status' => Payment::STATUS_FAILED]);

                Log::warning('Payment webhook amount mismatch; marked failed without crediting wallet.', [
                    'reference' => $payment->reference,
                    'expected_amount' => $payment->amount,
                    'received_amount' => (int) $payloadAmount,
                ]);

                throw new DomainException('Payment amount mismatch.', 422);
            }

            if ($outcome === Payment::STATUS_FAILED) {
                $payment->update(['status' => Payment::STATUS_FAILED]);

                Log::info('Payment webhook marked deposit as failed.', [
                    'reference' => $payment->reference,
                    'amount' => $payment->amount,
                ]);

                return [
                    'payment' => $payment->fresh(),
                    'already_processed' => false,
                ];
            }

            // Lock wallet row before mutating balance and inserting ledger entry.
            $wallet = Wallet::where('id', $payment->wallet_id)
                ->lockForUpdate()
                ->firstOrFail();

            $balanceBefore = $wallet->balance;
            $balanceAfter = $balanceBefore + $payment->amount;

            $wallet->update(['balance' => $balanceAfter]);

            $payment->update([
                'status' => Payment::STATUS_SUCCESS,
                'paid_at' => now(),
            ]);

            LedgerTransaction::create([
                'user_id' => $payment->user_id,
                'wallet_id' => $wallet->id,
                'type' => LedgerTransaction::TYPE_DEPOSIT,
                'amount' => $payment->amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reference' => $payment->reference,
                'status' => LedgerTransaction::STATUS_COMPLETED,
                'description' => 'Wallet deposit confirmed via ' . $payment->provider,
                'meta' => [
                    'payment_id' => $payment->id,
                    'provider' => $payment->provider,
                ],
            ]);

            Log::info('Payment webhook confirmed deposit and credited wallet.', [
                'reference' => $payment->reference,
                'amount' => $payment->amount,
                'user_id' => $payment->user_id,
            ]);

            return [
                'payment' => $payment->fresh(),
                'already_processed' => false,
            ];
        });
    }

    private function extractReference(array $payload): ?string
    {
        $reference = data_get($payload, 'data.reference') ?? data_get($payload, 'reference');

        return is_string($reference) && $reference !== '' ? $reference : null;
    }

    private function resolveOutcome(array $payload): ?string
    {
        $event = data_get($payload, 'event');
        $status = data_get($payload, 'data.status') ?? data_get($payload, 'status');

        if ($event === 'charge.success' || $status === Payment::STATUS_SUCCESS) {
            return Payment::STATUS_SUCCESS;
        }

        if ($event === 'charge.failed' || $status === Payment::STATUS_FAILED) {
            return Payment::STATUS_FAILED;
        }

        return null;
    }
}
