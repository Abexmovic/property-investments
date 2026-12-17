<?php

namespace App\Services\Payments;

use App\Models\User;

interface PaymentProviderInterface
{
    public function name(): string;

    /**
     * Initiate a deposit transaction with the payment provider.
     *
     * @return array<string, mixed>
     */
    public function initiatePayment(User $user, int $amountNaira, string $reference): array;

    /**
     * Verify the incoming webhook signature using timing-safe comparison.
     */
    public function verifyWebhookSignature(string $rawPayload, ?string $signature): bool;

    /**
     * Generate a valid signature for a raw payload (used in mock/demo mode and tests).
     */
    public function signPayload(string $rawPayload): string;
}
