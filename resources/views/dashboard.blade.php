@extends('layouts.app')

@section('title', 'Dashboard — PropShare')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Investor Dashboard</h1>
        <p class="text-sm text-slate-600">Overview of your Naira wallet, portfolio investments, and ledger activity.</p>
    </div>
    <div class="flex gap-2">
        <a href="/wallet" class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-500">Fund Wallet</a>
        <a href="/properties" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800">Browse Properties</a>
    </div>
</div>

<div id="dash-alert" class="hidden"></div>

<div class="grid sm:grid-cols-3 gap-4 mb-8">
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Wallet Balance</p>
        <p id="stat-balance" class="text-2xl font-bold text-slate-900 mt-1">₦0</p>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Invested</p>
        <p id="stat-invested" class="text-2xl font-bold text-emerald-600 mt-1">₦0</p>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Active Investments</p>
        <p id="stat-count" class="text-2xl font-bold text-slate-900 mt-1">0</p>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
        <h2 class="font-semibold text-slate-900">Recent Ledger Transactions</h2>
        <a href="/wallet" class="text-sm text-emerald-600 font-medium hover:underline">View Wallet</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                <tr>
                    <th class="px-6 py-3">Type</th>
                    <th class="px-6 py-3">Reference</th>
                    <th class="px-6 py-3">Amount</th>
                    <th class="px-6 py-3">Balance After</th>
                    <th class="px-6 py-3">Status</th>
                    <th class="px-6 py-3">Date</th>
                </tr>
            </thead>
            <tbody id="recent-tx-body" class="divide-y divide-slate-100">
                <tr><td colspan="6" class="px-6 py-6 text-center text-slate-500">Loading...</td></tr>
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', async () => {
  if (!AppClient.requireAuth()) return;

  try {
    const [walletRes, invRes] = await Promise.all([
      AppClient.api('/api/wallet'),
      AppClient.api('/api/investments'),
    ]);

    document.getElementById('stat-balance').textContent = AppClient.formatNaira(walletRes.data.wallet.balance);
    document.getElementById('stat-invested').textContent = AppClient.formatNaira(walletRes.data.wallet.total_invested);
    document.getElementById('stat-count').textContent = invRes.data.investments.length;

    const tbody = document.getElementById('recent-tx-body');
    const txs = walletRes.data.transactions || [];
    if (txs.length === 0) {
      tbody.innerHTML = '<tr><td colspan="6" class="px-6 py-6 text-center text-slate-500">No ledger transactions yet.</td></tr>';
      return;
    }

    tbody.innerHTML = txs.slice(0, 8).map((tx) => {
      const badge = tx.type === 'deposit'
        ? 'bg-emerald-50 text-emerald-700'
        : 'bg-blue-50 text-blue-700';
      return `
        <tr>
          <td class="px-6 py-3"><span class="px-2 py-0.5 rounded text-xs font-semibold uppercase ${badge}">${AppClient.escapeHtml(tx.type)}</span></td>
          <td class="px-6 py-3 font-mono text-xs text-slate-700">${AppClient.escapeHtml(tx.reference)}</td>
          <td class="px-6 py-3 font-semibold">${AppClient.formatNaira(tx.amount)}</td>
          <td class="px-6 py-3 text-slate-600">${AppClient.formatNaira(tx.balance_after)}</td>
          <td class="px-6 py-3"><span class="text-xs font-medium text-emerald-700">${AppClient.escapeHtml(tx.status)}</span></td>
          <td class="px-6 py-3 text-slate-500">${new Date(tx.created_at).toLocaleString()}</td>
        </tr>`;
    }).join('');
  } catch (err) {
    AppClient.showAlert('dash-alert', 'error', err.message);
  }
});
</script>
@endpush
