<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\SimulateWebhookRequest;
use App\Http\Requests\Wallet\InitiateDepositRequest;
use App\Models\Payment;
use App\Services\Payments\PaymentProviderInterface;
use App\Services\PaymentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly PaymentProviderInterface $provider,
    ) {}

    public function initiateDeposit(InitiateDepositRequest $request): JsonResponse
    {
        $result = $this->paymentService->initiateDeposit(
            $request->user(),
            (int) $request->validated('amount')
        );

        return $this->success('Deposit initiated successfully.', [
            'reference' => $result['payment']->reference,
            'amount' => $result['payment']->amount,
            'currency' => $result['payment']->currency,
            'status' => $result['payment']->status,
            'provider' => $result['provider'],
        ], 201);
    }

    public function webhook(Request $request): JsonResponse
    {
        $rawPayload = $request->getContent();
        $signature = $request->header('X-Webhook-Signature') ?? $request->header('X-Paystack-Signature');
        $payload = json_decode($rawPayload, true);

        if (! is_array($payload)) {
            $payload = $request->all();
        }

        $result = $this->paymentService->handleWebhook($rawPayload, $signature, $payload);

        $message = $result['already_processed']
            ? 'Webhook already processed.'
            : 'Webhook processed successfully.';

        return $this->success($message, [
            'reference' => $result['payment']->reference,
            'status' => $result['payment']->status,
            'amount' => $result['payment']->amount,
            'already_processed' => $result['already_processed'],
        ]);
    }

    /**
     * Demo helper: signs a webhook payload on the server using the shared secret
     * and dispatches it to the real webhook endpoint, so the demo UI never holds secrets.
     */
    public function simulateDemoWebhook(SimulateWebhookRequest $request): JsonResponse
    {
        if (! config('payments.demo_simulation_enabled') || config('payments.driver') !== 'mock') {
            throw new DomainException('Demo payment simulation is disabled.', 403);
        }

        $validated = $request->validated();
        $payment = Payment::where('reference', $validated['reference'])->firstOrFail();

        if ($payment->user_id !== $request->user()->id) {
            return $this->error('Forbidden.', 403);
        }

        $outcome = $validated['outcome'] ?? 'success';
        $event = $outcome === 'failed' ? 'charge.failed' : 'charge.success';

        $payload = [
            'event' => $event,
            'data' => [
                'reference' => $payment->reference,
                'amount' => $payment->amount,
                'status' => $outcome,
            ],
        ];

        $rawPayload = json_encode($payload, JSON_THROW_ON_ERROR);
        $signature = $this->provider->signPayload($rawPayload);

        $result = $this->paymentService->handleWebhook($rawPayload, $signature, $payload);

        return $this->success('Demo webhook processed.', [
            'reference' => $result['payment']->reference,
            'status' => $result['payment']->status,
            'amount' => $result['payment']->amount,
            'already_processed' => $result['already_processed'],
        ]);
    }
}
