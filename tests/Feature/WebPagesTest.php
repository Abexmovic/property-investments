<?php

namespace Tests\Feature;

use App\Models\LedgerTransaction;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WebPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_frontend_pages_render_successfully(): void
    {
        $routes = [
            '/',
            '/login',
            '/register',
            '/dashboard',
            '/properties',
            '/properties/1',
            '/wallet',
            '/investments',
            '/admin/properties',
        ];

        foreach ($routes as $route) {
            $this->get($route)->assertOk();
        }
    }

    public function test_demo_webhook_simulator_credits_wallet_idempotently(): void
    {
        $user = User::factory()->withWallet(0)->create();
        Sanctum::actingAs($user);

        $deposit = $this->postJson('/api/wallet/deposit', ['amount' => 30000])->assertCreated();
        $reference = $deposit->json('data.reference');

        $this->postJson('/api/wallet/demo-confirm', [
            'reference' => $reference,
            'outcome' => 'success',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', Payment::STATUS_SUCCESS)
            ->assertJsonPath('data.already_processed', false);

        // Calling demo confirm a second time must remain idempotent
        $this->postJson('/api/wallet/demo-confirm', [
            'reference' => $reference,
            'outcome' => 'success',
        ])
            ->assertOk()
            ->assertJsonPath('data.already_processed', true);

        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'balance' => 30000,
        ]);

        $this->assertSame(1, LedgerTransaction::where('reference', $reference)->count());
    }
}
