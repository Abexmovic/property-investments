<?php

namespace Tests\Feature;

use App\Models\LedgerTransaction;
use App\Models\Payment;
use App\Models\User;
use App\Services\Payments\PaymentProviderInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    private function postSignedWebhook(array $payload, ?string $overrideSignature = null)
    {
        $rawPayload = json_encode($payload, JSON_THROW_ON_ERROR);
        $provider = app(PaymentProviderInterface::class);
        $signature = $overrideSignature ?? $provider->signPayload($rawPayload);

        return $this->call(
            'POST',
            '/api/webhooks/payment',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_X_WEBHOOK_SIGNATURE' => $signature,
            ],
            $rawPayload
        );
    }

    public function test_deposit_initiation_creates_pending_payment_with_unique_reference(): void
    {
        $user = User::factory()->withWallet(0)->create();
        Sanctum::actingAs($user);

        $first = $this->postJson('/api/wallet/deposit', ['amount' => 50000]);
        $second = $this->postJson('/api/wallet/deposit', ['amount' => 50000]);

        $first->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.amount', 50000)
            ->assertJsonPath('data.status', 'pending');

        $second->assertCreated();

        $ref1 = $first->json('data.reference');
        $ref2 = $second->json('data.reference');

        $this->assertNotEmpty($ref1);
        $this->assertNotSame($ref1, $ref2);

        $this->assertDatabaseHas('payments', [
            'user_id' => $user->id,
            'reference' => $ref1,
            'amount' => 50000,
            'status' => 'pending',
        ]);

        // Wallet balance must remain 0 until webhook confirmation
        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'balance' => 0,
        ]);
    }

    public function test_webhook_with_bad_signature_is_rejected_and_wallet_is_not_credited(): void
    {
        $user = User::factory()->withWallet(0)->create();
        Sanctum::actingAs($user);

        $init = $this->postJson('/api/wallet/deposit', ['amount' => 75000]);
        $reference = $init->json('data.reference');

        $payload = [
            'event' => 'charge.success',
            'data' => [
                'reference' => $reference,
                'amount' => 75000,
                'status' => 'success',
            ],
        ];

        $response = $this->postSignedWebhook($payload, 'invalid-forged-signature');

        $response->assertStatus(401)
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('payments', [
            'reference' => $reference,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'balance' => 0,
        ]);

        $this->assertDatabaseCount('ledger_transactions', 0);
    }

    public function test_webhook_with_good_signature_credits_wallet_once_and_writes_ledger_record(): void
    {
        $user = User::factory()->withWallet(10000)->create();
        Sanctum::actingAs($user);

        $init = $this->postJson('/api/wallet/deposit', ['amount' => 40000]);
        $reference = $init->json('data.reference');

        $response = $this->postSignedWebhook([
            'event' => 'charge.success',
            'data' => [
                'reference' => $reference,
                'amount' => 40000,
                'status' => 'success',
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'success')
            ->assertJsonPath('data.already_processed', false);

        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'balance' => 50000,
        ]);

        $this->assertDatabaseHas('ledger_transactions', [
            'user_id' => $user->id,
            'type' => LedgerTransaction::TYPE_DEPOSIT,
            'amount' => 40000,
            'balance_before' => 10000,
            'balance_after' => 50000,
            'reference' => $reference,
            'status' => LedgerTransaction::STATUS_COMPLETED,
        ]);
    }

    /**
     * Centrepiece Idempotency Test:
     * Replaying the exact same signed webhook twice must credit the wallet ONLY ONCE
     * and write ONLY ONE ledger record.
     */
    public function test_same_webhook_sent_twice_credits_wallet_only_once(): void
    {
        $user = User::factory()->withWallet(5000)->create();
        Sanctum::actingAs($user);

        $init = $this->postJson('/api/wallet/deposit', ['amount' => 100000]);
        $reference = $init->json('data.reference');

        $webhookPayload = [
            'event' => 'charge.success',
            'data' => [
                'reference' => $reference,
                'amount' => 100000,
                'status' => 'success',
            ],
        ];

        // First delivery: credits wallet and records ledger entry
        $firstAttempt = $this->postSignedWebhook($webhookPayload);
        $firstAttempt->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'success')
            ->assertJsonPath('data.already_processed', false);

        // Second delivery (duplicate webhook replay): must be idempotent
        $secondAttempt = $this->postSignedWebhook($webhookPayload);
        $secondAttempt->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'success')
            ->assertJsonPath('data.already_processed', true);

        // Balance must be 5,000 + 100,000 = 105,000 (NOT 205,000)
        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'balance' => 105000,
        ]);

        // Exactly one ledger transaction recorded for this reference
        $this->assertSame(1, LedgerTransaction::where('reference', $reference)->count());
        $this->assertSame(Payment::STATUS_SUCCESS, Payment::where('reference', $reference)->value('status'));
    }

    public function test_failed_payment_webhook_marks_payment_failed_and_does_not_credit_wallet(): void
    {
        $user = User::factory()->withWallet(2000)->create();
        Sanctum::actingAs($user);

        $init = $this->postJson('/api/wallet/deposit', ['amount' => 50000]);
        $reference = $init->json('data.reference');

        $response = $this->postSignedWebhook([
            'event' => 'charge.failed',
            'data' => [
                'reference' => $reference,
                'amount' => 50000,
                'status' => 'failed',
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'failed');

        $this->assertDatabaseHas('payments', [
            'reference' => $reference,
            'status' => 'failed',
        ]);

        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'balance' => 2000,
        ]);

        $this->assertDatabaseCount('ledger_transactions', 0);
    }
}
