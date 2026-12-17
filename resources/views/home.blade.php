@extends('layouts.app')

@section('title', 'PropShare — Co-Own Real Estate in Units')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8 sm:p-12">
    <span class="inline-block px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold uppercase tracking-wide mb-4">
        Laravel API + Demo Interface
    </span>
    <h1 class="text-3xl sm:text-4xl font-bold text-slate-900 mb-4 max-w-2xl">
        Fractional Property Investment &amp; Immutable Ledger Demo
    </h1>
    <p class="text-slate-600 max-w-2xl mb-8 leading-relaxed">
        Co-own vetted properties in Naira-denominated units. Fund your wallet through an HMAC-signed, idempotent payment webhook flow and purchase units safely with database row locking.
    </p>
    <div class="flex flex-wrap gap-3">
        <a href="/login" class="px-5 py-2.5 rounded-lg bg-slate-900 text-white font-semibold hover:bg-slate-800 transition">
            Log In to Demo
        </a>
        <a href="/register" class="px-5 py-2.5 rounded-lg bg-emerald-600 text-white font-semibold hover:bg-emerald-500 transition">
            Create Investor Account
        </a>
        <a href="/properties" class="px-5 py-2.5 rounded-lg border border-slate-300 text-slate-700 font-semibold hover:bg-slate-100 transition">
            Explore Properties
        </a>
    </div>

    <div class="grid sm:grid-cols-3 gap-5 mt-10 pt-8 border-t border-slate-200">
        <div>
            <h3 class="font-semibold text-slate-900 mb-1">Integer Naira Ledger</h3>
            <p class="text-sm text-slate-600">Every credit and debit writes an immutable ledger record inside a database transaction.</p>
        </div>
        <div>
            <h3 class="font-semibold text-slate-900 mb-1">Idempotent Webhooks</h3>
            <p class="text-sm text-slate-600">Timing-safe HMAC-SHA512 verification and row locking prevent duplicate wallet credits.</p>
        </div>
        <div>
            <h3 class="font-semibold text-slate-900 mb-1">Row-Locked Investments</h3>
            <p class="text-sm text-slate-600">Concurrent buyers cannot oversell the final unit of an open property.</p>
        </div>
    </div>
</div>
@endsection
