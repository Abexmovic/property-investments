@extends('layouts.app')

@section('title', 'Property Details — PropShare')

@section('content')
<div class="mb-4">
    <a href="/properties" class="text-sm text-slate-600 hover:text-slate-900">&larr; Back to Properties</a>
</div>

<div id="prop-alert" class="hidden"></div>

<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6 sm:p-8">
        <div class="flex items-center justify-between gap-2 mb-3">
            <span id="prop-status" class="px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase bg-slate-100 text-slate-700">Loading...</span>
            <span id="prop-return" class="text-sm font-semibold text-emerald-700"></span>
        </div>
        <h1 id="prop-title" class="text-2xl sm:text-3xl font-bold text-slate-900 mb-2">Loading property...</h1>
        <p id="prop-location" class="text-sm text-slate-500 mb-6"></p>
        <p id="prop-description" class="text-slate-700 leading-relaxed mb-8"></p>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-6 border-t border-slate-200 text-sm">
            <div>
                <p class="text-slate-500">Total Value</p>
                <p id="prop-total-value" class="font-bold text-slate-900 mt-0.5">-</p>
            </div>
            <div>
                <p class="text-slate-500">Price / Unit</p>
                <p id="prop-unit-price" class="font-bold text-slate-900 mt-0.5">-</p>
            </div>
            <div>
                <p class="text-slate-500">Available Units</p>
                <p id="prop-available" class="font-bold text-slate-900 mt-0.5">-</p>
            </div>
            <div>
                <p class="text-slate-500">Total Units</p>
                <p id="prop-total-units" class="font-bold text-slate-900 mt-0.5">-</p>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6 h-fit">
        <h2 class="text-lg font-bold text-slate-900 mb-1">Invest in Units</h2>
        <p class="text-xs text-slate-500 mb-4">Your Wallet Balance: <strong id="wallet-balance" class="text-slate-900">₦0</strong></p>

        <form id="invest-form" class="space-y-4">
            <div>
                <label for="units" class="block text-sm font-medium text-slate-700 mb-1">Number of Units</label>
                <input id="units" type="number" min="1" value="1" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none">
            </div>

            <div class="rounded-lg bg-slate-50 border border-slate-200 p-3 text-sm flex items-center justify-between">
                <span class="text-slate-600">Total Cost</span>
                <span id="total-cost" class="text-lg font-bold text-slate-900">₦0</span>
            </div>

            <button id="invest-btn" type="submit" class="w-full py-2.5 rounded-lg bg-emerald-600 text-white font-semibold hover:bg-emerald-500 transition disabled:opacity-50">
                Confirm Investment
            </button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
const propertyId = {{ (int) $propertyId }};
let currentProperty = null;

function updateTotalCost() {
  if (!currentProperty) return;
  const units = Math.max(0, parseInt(document.getElementById('units').value || '0', 10));
  document.getElementById('total-cost').textContent = AppClient.formatNaira(units * currentProperty.price_per_unit);
}

async function loadPropertyPage() {
  const [propRes, walletRes] = await Promise.all([
    AppClient.api(`/api/properties/${propertyId}`),
    AppClient.api('/api/wallet'),
  ]);

  currentProperty = propRes.data.property;
  document.getElementById('wallet-balance').textContent = AppClient.formatNaira(walletRes.data.wallet.balance);

  document.getElementById('prop-title').textContent = currentProperty.title;
  document.getElementById('prop-location').textContent = currentProperty.location;
  document.getElementById('prop-description').textContent = currentProperty.description;
  document.getElementById('prop-return').textContent = `${currentProperty.expected_annual_return}% Annual Return`;
  document.getElementById('prop-total-value').textContent = AppClient.formatNaira(currentProperty.total_value);
  document.getElementById('prop-unit-price').textContent = AppClient.formatNaira(currentProperty.price_per_unit);
  document.getElementById('prop-available').textContent = Number(currentProperty.available_units).toLocaleString();
  document.getElementById('prop-total-units').textContent = Number(currentProperty.total_units).toLocaleString();

  const statusEl = document.getElementById('prop-status');
  statusEl.textContent = currentProperty.status;
  statusEl.className = currentProperty.status === 'open'
    ? 'px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase bg-emerald-50 text-emerald-700'
    : 'px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase bg-slate-100 text-slate-700';

  const investBtn = document.getElementById('invest-btn');
  investBtn.disabled = currentProperty.status !== 'open' || currentProperty.available_units < 1;
  updateTotalCost();
}

document.addEventListener('DOMContentLoaded', async () => {
  if (!AppClient.requireAuth()) return;
  try {
    await loadPropertyPage();
  } catch (err) {
    AppClient.showAlert('prop-alert', 'error', err.message);
  }
});

document.getElementById('units').addEventListener('input', updateTotalCost);

document.getElementById('invest-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  AppClient.hideAlert('prop-alert');
  const btn = document.getElementById('invest-btn');
  btn.disabled = true;
  btn.textContent = 'Processing...';

  try {
    const units = parseInt(document.getElementById('units').value, 10);
    const res = await AppClient.api('/api/investments', {
      method: 'POST',
      body: JSON.stringify({ property_id: propertyId, units }),
    });
    AppClient.showAlert(
      'prop-alert',
      'success',
      `Investment successful! Reference: ${res.data.investment.reference}. Bought ${units} unit(s).`
    );
    await loadPropertyPage();
  } catch (err) {
    AppClient.showAlert('prop-alert', 'error', err.message);
  } finally {
    btn.disabled = !currentProperty || currentProperty.status !== 'open';
    btn.textContent = 'Confirm Investment';
  }
});
</script>
@endpush
