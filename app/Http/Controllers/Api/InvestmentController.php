<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Investment\StoreInvestmentRequest;
use App\Models\Investment;
use App\Services\InvestmentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvestmentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly InvestmentService $investmentService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $investments = $request->user()
            ->investments()
            ->with('property')
            ->latest()
            ->get();

        return $this->success('Investments fetched successfully.', [
            'investments' => $investments,
        ]);
    }

    public function show(Investment $investment): JsonResponse
    {
        $this->authorize('view', $investment);

        return $this->success('Investment fetched successfully.', [
            'investment' => $investment->load('property'),
        ]);
    }

    public function store(StoreInvestmentRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $investment = $this->investmentService->invest(
            user: $request->user(),
            propertyId: (int) $validated['property_id'],
            units: (int) $validated['units'],
        );

        return $this->success('Investment completed successfully.', [
            'investment' => $investment,
        ], 201);
    }
}
