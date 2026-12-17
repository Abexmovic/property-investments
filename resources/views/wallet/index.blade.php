@extends('layouts.app')

@section('title', 'Wallet — PropShare')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Naira Wallet &amp; Ledger</h1>
    <p class="text-sm text-slate-600">Initiate deposits, test the mocked payment webhook, and inspect your immutable ledger.</p>
</div>

<div id="wallet-alert" class="hidden"></div>

<div class="grid lg:grid-cols-3 gap-6 mb-8">
    <div class="bg-slate-900 text-white rounded-xl p-6 flex flex-col justify-between">
        <div>
            <p class="text-xs uppercase tracking-wide text-slate-400">Available Wallet Balance</p>
            <p id="wallet-balance" class="text-3xl font-bold mt-2">₦0</p>
        </div>
        <p class="text-xs text-slate-400 mt-6">Stored strictly as integer Naira. Updated only via locked database transactions.</p>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="font-bold text-slate-900 mb-1">Deposit Funds</h2>
        <p class="text-xs text-slate-500 mb-4">Creates a pending deposit with a unique reference.</p>
        <form id="deposit-form" class="space-y-3">
            <div>
                <label for="deposit-amount" class="block text-xs font-medium text-slate-700 mb-1">Amount (NGN)</label>
                <input id="deposit-amount" type="number" min="100" step="1" value="50000" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button id="deposit-btn" type="submit" class="w-full py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-500">
                Initiate Deposit
            </button>
        </form>
    </div>

    <div class="bg-amber-50 rounded-xl border border-amber-200 p-6">
        <div class="flex items-center justify-between mb-1">
            <h2 class="font-bold text-amber-950">Demo Webhook Simulator</h2>
            <span class="px-2 py-0.5 rounded bg-amber-200 text-amber-900 text-[10px] font-bold uppercase">Demo Only</span>
        </div>
        <p class="text-xs text-amber-900 mb-3">
            Simulates the mock payment provider sending a signed webhook to confirm a pending deposit (no real money).
        </p>
        <div id="pending-payments-list" class="space-y-2 text-xs text-amber-950">
            <p class="text-amber-800">Initiate a deposit to test webhook confirmation.</p>
        </div>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200">
        <h2 class="font-semibold text-slate-900">Transaction History (Ledger)</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                <tr>
                    <th class="px-6 py-3">Type</th>
                    <th class="px-6 py-3">Reference</th>
                    <th class="px-6 py-3">Amount</th>
                    <th class="px-6 py-3">Before</th>
                    <th class="px-6 py-3">After</th>
                    <th class="px-6 py-3">Status</th>
                    <th class="px-6 py-3">Description</th>
                </tr>
            </thead>
            <tbody id="tx-history-body" class="divide-y divide-slate-100">
                <tr><td colspan="7" class="px-6 py-6 text-center text-slate-500">Loading...</td></tr>
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
async function refreshWallet() {
  const res = await AppClient.api('/api/wallet');
  document.getElementById('wallet-balance').textContent = AppClient.formatNaira(res.data.wallet.balance);

  const pendingBox = document.getElementById('pending-payments-list');
  const pending = res.data.pending_payments || [];
  if (pending.length === 0) {
    pendingBox.innerHTML = '<p class="text-amber-800">No pending deposits. Initiate one on the left to test the demo webhook.</p>';
  } else {
    pendingBox.innerHTML = pending.map((p) => `
      <div class="rounded-lg bg-white border border-amber-200 p-3 space-y-2">
        <div class="flex justify-between font-semibold">
          <span>${AppClient.formatNaira(p.amount)}</span>
          <span class="font-mono text-[11px] text-slate-600">${AppClient.escapeHtml(p.reference)}</span>
        </div>
        <div class="flex gap-2">
          <button type="button" onclick="simulateWebhook('${AppClient.escapeHtml(p.reference)}', 'success')" class="flex-1 py-1.5 px-2 rounded bg-emerald-600 text-white font-semibold hover:bg-emerald-500">
            Demo: Confirm Payment
          </button>
          <button type="button" onclick="simulateWebhook('${AppClient.escapeHtml(p.reference)}', 'failed')" class="py-1.5 px-2 rounded bg-rose-600 text-white font-semibold hover:bg-rose-500">
            Fail
          </button>
        </div>
      </div>
    `).join('');
  }

  const tbody = document.getElementById('tx-history-body');
  const txs = res.data.transactions || [];
  if (txs.length === 0) {
    tbody.innerHTML = '<tr><td colspan="7" class="px-6 py-6 text-center text-slate-500">No ledger transactions recorded yet.</td></tr>';
  } else {
    tbody.innerHTML = txs.map((tx) => `
      <tr>
        <td class="px-6 py-3 uppercase text-xs font-semibold">${AppClient.escapeHtml(tx.type)}</td>
        <td class="px-6 py-3 font-mono text-xs">${AppClient.escapeHtml(tx.reference)}</td>
        <td class="px-6 py-3 font-semibold">${AppClient.formatNaira(tx.amount)}</td>
        <td class="px-6 py-3 text-slate-500">${AppClient.formatNaira(tx.balance_before)}</td>
        <td class="px-6 py-3 font-medium">${AppClient.formatNaira(tx.balance_after)}</td>
        <td class="px-6 py-3 text-emerald-700 text-xs font-semibold">${AppClient.escapeHtml(tx.status)}</td>
        <td class="px-6 py-3 text-slate-600">${AppClient.escapeHtml(tx.description || '')}</td>
      </tr>
    `).join('');
  }
}

async function simulateWebhook(reference, outcome) {
  AppClient.hideAlert('wallet-alert');
  try {
    const res = await AppClient.api('/api/wallet/demo-confirm', {
      method: 'POST',
      body: JSON.stringify({ reference, outcome }),
    });
    AppClient.showAlert(
      'wallet-alert',
      outcome === 'success' ? 'success' : 'error',
      outcome === 'success'
        ? `Demo webhook confirmed deposit ${res.data.reference} (${AppClient.formatNaira(res.data.amount)}). Wallet credited!`
        : `Demo webhook marked deposit ${res.data.reference} as failed. Wallet unchanged.`
    );
    await refreshWallet();
  } catch (err) {
    AppClient.showAlert('wallet-alert', 'error', err.message);
  }
}

document.addEventListener('DOMContentLoaded', async () => {
  if (!AppClient.requireAuth()) return;
  try {
    await refreshWallet();
  } catch (err) {
    AppClient.showAlert('wallet-alert', 'error', err.message);
  }
});

document.getElementById('deposit-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  AppClient.hideAlert('wallet-alert');
  const btn = document.getElementById('deposit-btn');
  btn.disabled = true;
  btn.textContent = 'Initiating...';

  try {
    const amount = parseInt(document.getElementById('deposit-amount').value, 10);
    const res = await AppClient.api('/api/wallet/deposit', {
      method: 'POST',
      body: JSON.stringify({ amount }),
    });
    AppClient.showAlert(
      'wallet-alert',
      'success',
      `Deposit initiated (${res.data.reference}). Use the Demo Webhook Simulator on the right to confirm.`
    );
    await refreshWallet();
  } catch (err) {
    AppClient.showAlert('wallet-alert', 'error', err.message);
  } finally {
    btn.disabled = false;
    btn.textContent = 'Initiate Deposit';
  }
});
</script>
@endpush
