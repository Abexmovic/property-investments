<?php

namespace App\Services\Payments;

use App\Models\User;

class MockPaymentProvider implements PaymentProviderInterface
{
    public function name(): string
    {
        return 'mock';
    }

    public function initiatePayment(User $user, int $amountNaira, string $reference): array
    {
        return [
            'provider' => $this->name(),
            'reference' => $reference,
            'amount' => $amountNaira,
            'currency' => config('payments.currency', 'NGN'),
            'checkout_url' => url("/wallet?demo_reference={$reference}"),
            'mode' => 'mock',
        ];
    }

    public function verifyWebhookSignature(string $rawPayload, ?string $signature): bool
    {
        $secret = (string) config('payments.webhook_secret', '');

        if ($secret === '' || $signature === null || $signature === '') {
            return false;
        }

        $expectedSignature = $this->signPayload($rawPayload);

        return hash_equals($expectedSignature, $signature);
    }

    public function signPayload(string $rawPayload): string
    {
        $secret = (string) config('payments.webhook_secret', '');

        return hash_hmac('sha512', $rawPayload, $secret);
    }
}
