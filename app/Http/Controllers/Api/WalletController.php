<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    use ApiResponse;

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        $wallet = Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['balance' => 0]
        );

        $transactions = $user->ledgerTransactions()
            ->latest()
            ->limit(25)
            ->get();

        $pendingPayments = $user->payments()
            ->where('status', 'pending')
            ->latest()
            ->get();

        $totalInvested = (int) $user->investments()->sum('total_amount');

        return $this->success('Wallet details fetched successfully.', [
            'wallet' => [
                'id' => $wallet->id,
                'balance' => $wallet->balance,
                'currency' => config('payments.currency', 'NGN'),
                'total_invested' => $totalInvested,
            ],
            'transactions' => $transactions,
            'pending_payments' => $pendingPayments,
        ]);
    }

    public function showWallet(Wallet $wallet): JsonResponse
    {
        $this->authorize('view', $wallet);

        return $this->success('Wallet fetched successfully.', [
            'wallet' => [
                'id' => $wallet->id,
                'user_id' => $wallet->user_id,
                'balance' => $wallet->balance,
                'currency' => config('payments.currency', 'NGN'),
            ],
        ]);
    }

    public function transactions(Request $request): JsonResponse
    {
        $transactions = $request->user()
            ->ledgerTransactions()
            ->latest()
            ->get();

        return $this->success('Ledger transactions fetched successfully.', [
            'transactions' => $transactions,
        ]);
    }
}
