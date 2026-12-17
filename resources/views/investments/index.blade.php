@extends('layouts.app')

@section('title', 'My Investments — PropShare')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">My Investments</h1>
        <p class="text-sm text-slate-600">All fractional property units owned by your account.</p>
    </div>
    <a href="/properties" class="px-4 py-2 rounded-lg bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800">Invest More</a>
</div>

<div id="inv-alert" class="hidden"></div>

<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                <tr>
                    <th class="px-6 py-3">Property</th>
                    <th class="px-6 py-3">Reference</th>
                    <th class="px-6 py-3">Units</th>
                    <th class="px-6 py-3">Unit Price</th>
                    <th class="px-6 py-3">Total Invested</th>
                    <th class="px-6 py-3">Status</th>
                    <th class="px-6 py-3">Date</th>
                </tr>
            </thead>
            <tbody id="investments-body" class="divide-y divide-slate-100">
                <tr><td colspan="7" class="px-6 py-6 text-center text-slate-500">Loading...</td></tr>
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', async () => {
  if (!AppClient.requireAuth()) return;
  const tbody = document.getElementById('investments-body');

  try {
    const res = await AppClient.api('/api/investments');
    const list = res.data.investments || [];
    if (list.length === 0) {
      tbody.innerHTML = '<tr><td colspan="7" class="px-6 py-8 text-center text-slate-500">You have not purchased any property units yet.</td></tr>';
      return;
    }

    tbody.innerHTML = list.map((inv) => `
      <tr>
        <td class="px-6 py-3">
          <a href="/properties/${inv.property_id}" class="font-semibold text-slate-900 hover:text-emerald-600">
            ${AppClient.escapeHtml(inv.property ? inv.property.title : 'Property #' + inv.property_id)}
          </a>
        </td>
        <td class="px-6 py-3 font-mono text-xs text-slate-600">${AppClient.escapeHtml(inv.reference)}</td>
        <td class="px-6 py-3 font-semibold">${Number(inv.units).toLocaleString()}</td>
        <td class="px-6 py-3">${AppClient.formatNaira(inv.price_per_unit)}</td>
        <td class="px-6 py-3 font-bold text-emerald-700">${AppClient.formatNaira(inv.total_amount)}</td>
        <td class="px-6 py-3"><span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 text-xs font-semibold uppercase">${AppClient.escapeHtml(inv.status)}</span></td>
        <td class="px-6 py-3 text-slate-500">${new Date(inv.created_at).toLocaleString()}</td>
      </tr>
    `).join('');
  } catch (err) {
    AppClient.showAlert('inv-alert', 'error', err.message);
  }
});
</script>
@endpush
