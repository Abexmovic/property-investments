<?php

namespace Tests\Feature;

use App\Models\Investment;
use App\Models\LedgerTransaction;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthorizationIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_view_another_users_wallet_or_investments(): void
    {
        $owner = User::factory()->withWallet(300000)->create();
        $intruder = User::factory()->withWallet(10000)->create();

        $property = Property::create([
            'title' => 'Maitama Smart Apartments',
            'location' => 'Maitama, Abuja',
            'description' => 'Sample property.',
            'total_value' => 10000000,
            'price_per_unit' => 25000,
            'total_units' => 400,
            'available_units' => 398,
            'expected_annual_return' => 17.50,
            'status' => Property::STATUS_OPEN,
        ]);

        $ownerInvestment = Investment::create([
            'user_id' => $owner->id,
            'property_id' => $property->id,
            'units' => 2,
            'price_per_unit' => 25000,
            'total_amount' => 50000,
            'reference' => 'INV-OWNER-001',
            'status' => Investment::STATUS_ACTIVE,
        ]);

        LedgerTransaction::create([
            'user_id' => $owner->id,
            'wallet_id' => $owner->wallet->id,
            'type' => LedgerTransaction::TYPE_DEPOSIT,
            'amount' => 300000,
            'balance_before' => 0,
            'balance_after' => 300000,
            'reference' => 'DEP-OWNER-001',
            'status' => LedgerTransaction::STATUS_COMPLETED,
        ]);

        Sanctum::actingAs($intruder);

        // 1. Direct access to owner's wallet or investment must return 403 Forbidden
        $this->getJson("/api/wallets/{$owner->wallet->id}")
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        $this->getJson("/api/investments/{$ownerInvestment->id}")
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        // 2. Listing endpoints must strictly scope to intruder's own records
        $this->getJson('/api/investments')
            ->assertOk()
            ->assertJsonCount(0, 'data.investments');

        $this->getJson('/api/wallet')
            ->assertOk()
            ->assertJsonPath('data.wallet.balance', 10000)
            ->assertJsonCount(0, 'data.transactions');

        $this->getJson('/api/wallet/transactions')
            ->assertOk()
            ->assertJsonCount(0, 'data.transactions');
    }
}
