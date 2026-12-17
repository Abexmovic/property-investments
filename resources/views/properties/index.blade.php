@extends('layouts.app')

@section('title', 'Properties — PropShare')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Investment Properties</h1>
        <p class="text-sm text-slate-600">Select an open property to inspect details and purchase fractional units.</p>
    </div>
    <div>
        <select id="status-filter" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="open" selected>Open Properties</option>
            <option value="">All Properties</option>
            <option value="funded">Funded</option>
            <option value="closed">Closed</option>
        </select>
    </div>
</div>

<div id="props-alert" class="hidden"></div>

<div id="properties-grid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
    <div class="col-span-full text-center py-12 text-slate-500">Loading properties...</div>
</div>
@endsection

@push('scripts')
<script>
async function loadProperties() {
  const status = document.getElementById('status-filter').value;
  const grid = document.getElementById('properties-grid');
  try {
    const query = status ? `?status=${encodeURIComponent(status)}` : '';
    const res = await AppClient.api(`/api/properties${query}`);
    const list = res.data.properties || [];

    if (list.length === 0) {
      grid.innerHTML = '<div class="col-span-full bg-white rounded-xl border border-slate-200 p-8 text-center text-slate-500">No properties match this filter.</div>';
      return;
    }

    grid.innerHTML = list.map((p) => {
      const badgeClass = p.status === 'open'
        ? 'bg-emerald-50 text-emerald-700'
        : (p.status === 'funded' ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-600');

      return `
        <div class="bg-white rounded-xl border border-slate-200 p-5 flex flex-col justify-between shadow-sm">
          <div>
            <div class="flex items-center justify-between gap-2 mb-3">
              <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold uppercase ${badgeClass}">${AppClient.escapeHtml(p.status)}</span>
              <span class="text-xs font-semibold text-emerald-700">${AppClient.escapeHtml(p.expected_annual_return)}% Est. Annual Return</span>
            </div>
            <h2 class="text-lg font-bold text-slate-900 mb-1">${AppClient.escapeHtml(p.title)}</h2>
            <p class="text-xs text-slate-500 mb-3">${AppClient.escapeHtml(p.location)}</p>
            <p class="text-sm text-slate-600 line-clamp-3 mb-4">${AppClient.escapeHtml(p.description)}</p>
          </div>

          <div class="pt-4 border-t border-slate-100 space-y-2 text-sm">
            <div class="flex justify-between">
              <span class="text-slate-500">Price / Unit</span>
              <span class="font-bold text-slate-900">${AppClient.formatNaira(p.price_per_unit)}</span>
            </div>
            <div class="flex justify-between">
              <span class="text-slate-500">Units Available</span>
              <span class="font-semibold text-slate-800">${Number(p.available_units).toLocaleString()} / ${Number(p.total_units).toLocaleString()}</span>
            </div>
            <a href="/properties/${p.id}" class="mt-3 block w-full text-center py-2 rounded-lg bg-slate-900 text-white font-semibold hover:bg-slate-800 transition">
              View &amp; Invest
            </a>
          </div>
        </div>`;
    }).join('');
  } catch (err) {
    AppClient.showAlert('props-alert', 'error', err.message);
  }
}

document.addEventListener('DOMContentLoaded', () => {
  if (!AppClient.requireAuth()) return;
  loadProperties();
  document.getElementById('status-filter').addEventListener('change', loadProperties);
});
</script>
@endpush
