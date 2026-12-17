<?php

namespace Tests\Feature;

use App\Models\LedgerTransaction;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InvestmentTest extends TestCase
{
    use RefreshDatabase;

    private function createProperty(array $overrides = []): Property
    {
        return Property::create(array_merge([
            'title' => 'Victoria Island Suites',
            'location' => 'Victoria Island, Lagos',
            'description' => 'Commercial investment property.',
            'total_value' => 10000000,
            'price_per_unit' => 50000,
            'total_units' => 200,
            'available_units' => 10,
            'expected_annual_return' => 19.00,
            'status' => Property::STATUS_OPEN,
        ], $overrides));
    }

    public function test_investing_deducts_wallet_reduces_available_units_and_creates_investment_and_ledger_records(): void
    {
        $user = User::factory()->withWallet(200000)->create();
        $property = $this->createProperty(['price_per_unit' => 50000, 'available_units' => 5]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/investments', [
            'property_id' => $property->id,
            'units' => 3,
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.investment.units', 3)
            ->assertJsonPath('data.investment.total_amount', 150000);

        $reference = $response->json('data.investment.reference');

        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'balance' => 50000,
        ]);

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'available_units' => 2,
            'status' => Property::STATUS_OPEN,
        ]);

        $this->assertDatabaseHas('investments', [
            'user_id' => $user->id,
            'property_id' => $property->id,
            'units' => 3,
            'price_per_unit' => 50000,
            'total_amount' => 150000,
            'reference' => $reference,
        ]);

        $this->assertDatabaseHas('ledger_transactions', [
            'user_id' => $user->id,
            'type' => LedgerTransaction::TYPE_INVESTMENT,
            'amount' => 150000,
            'balance_before' => 200000,
            'balance_after' => 50000,
            'reference' => $reference,
            'status' => LedgerTransaction::STATUS_COMPLETED,
        ]);
    }

    public function test_buying_last_available_units_marks_property_as_funded(): void
    {
        $user = User::factory()->withWallet(100000)->create();
        $property = $this->createProperty(['price_per_unit' => 50000, 'available_units' => 2]);

        Sanctum::actingAs($user);

        $this->postJson('/api/investments', [
            'property_id' => $property->id,
            'units' => 2,
        ])->assertCreated();

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'available_units' => 0,
            'status' => Property::STATUS_FUNDED,
        ]);
    }

    public function test_investing_with_insufficient_balance_fails_and_changes_nothing(): void
    {
        $user = User::factory()->withWallet(40000)->create();
        $property = $this->createProperty(['price_per_unit' => 50000, 'available_units' => 5]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/investments', [
            'property_id' => $property->id,
            'units' => 1,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'balance' => 40000,
        ]);

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'available_units' => 5,
            'status' => Property::STATUS_OPEN,
        ]);

        $this->assertDatabaseCount('investments', 0);
        $this->assertDatabaseCount('ledger_transactions', 0);
    }

    public function test_investing_in_closed_property_fails_and_changes_nothing(): void
    {
        $user = User::factory()->withWallet(500000)->create();
        $property = $this->createProperty([
            'price_per_unit' => 50000,
            'available_units' => 5,
            'status' => Property::STATUS_CLOSED,
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/investments', [
            'property_id' => $property->id,
            'units' => 1,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'balance' => 500000,
        ]);

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'available_units' => 5,
            'status' => Property::STATUS_CLOSED,
        ]);

        $this->assertDatabaseCount('investments', 0);
        $this->assertDatabaseCount('ledger_transactions', 0);
    }
}
