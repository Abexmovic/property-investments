@extends('layouts.app')

@section('title', 'Admin Property Manager — PropShare')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-900">Admin: Property Management</h1>
    <p class="text-sm text-slate-600">Create, edit, or close fractional properties. Protected by admin middleware &amp; policies.</p>
</div>

<div id="admin-alert" class="hidden"></div>

<div id="admin-restricted" class="hidden bg-rose-50 border border-rose-200 rounded-xl p-6 text-rose-800 text-sm">
    Access denied. Only users with the <strong>admin</strong> role can manage properties.
</div>

<div id="admin-panel" class="hidden grid lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-6 h-fit">
        <h2 id="form-heading" class="text-lg font-bold text-slate-900 mb-4">Create Property</h2>
        <form id="property-form" class="space-y-3 text-sm">
            <input type="hidden" id="edit-id">
            <div>
                <label class="block font-medium text-slate-700 mb-1">Title</label>
                <input id="title" type="text" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-medium text-slate-700 mb-1">Location</label>
                <input id="location" type="text" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-medium text-slate-700 mb-1">Description</label>
                <textarea id="description" rows="3" required class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Total Value (₦)</label>
                    <input id="total_value" type="number" min="1" step="1" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Price / Unit (₦)</label>
                    <input id="price_per_unit" type="number" min="1" step="1" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Total Units</label>
                    <input id="total_units" type="number" min="1" step="1" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Available Units</label>
                    <input id="available_units" type="number" min="0" step="1" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Annual Return (%)</label>
                    <input id="expected_annual_return" type="number" step="0.01" min="0" max="100" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-medium text-slate-700 mb-1">Status</label>
                    <select id="status" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="open">Open</option>
                        <option value="funded">Funded</option>
                        <option value="closed">Closed</option>
                    </select>
                </div>
            </div>
            <div class="flex gap-2 pt-2">
                <button id="save-btn" type="submit" class="flex-1 py-2.5 rounded-lg bg-slate-900 text-white font-semibold hover:bg-slate-800">
                    Save Property
                </button>
                <button id="cancel-edit-btn" type="button" onclick="resetForm()" class="hidden px-4 py-2.5 rounded-lg border border-slate-300 text-slate-700">
                    Cancel
                </button>
            </div>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden h-fit">
        <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="font-semibold text-slate-900">All Properties</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-3">Property</th>
                        <th class="px-4 py-3">Unit Price</th>
                        <th class="px-4 py-3">Available</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody id="admin-properties-body" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let cachedProperties = [];

function resetForm() {
  document.getElementById('edit-id').value = '';
  document.getElementById('property-form').reset();
  document.getElementById('form-heading').textContent = 'Create Property';
  document.getElementById('cancel-edit-btn').classList.add('hidden');
}

function editProperty(id) {
  const p = cachedProperties.find((item) => item.id === id);
  if (!p) return;
  document.getElementById('edit-id').value = p.id;
  document.getElementById('title').value = p.title;
  document.getElementById('location').value = p.location;
  document.getElementById('description').value = p.description;
  document.getElementById('total_value').value = p.total_value;
  document.getElementById('price_per_unit').value = p.price_per_unit;
  document.getElementById('total_units').value = p.total_units;
  document.getElementById('available_units').value = p.available_units;
  document.getElementById('expected_annual_return').value = p.expected_annual_return;
  document.getElementById('status').value = p.status;
  document.getElementById('form-heading').textContent = `Edit Property #${p.id}`;
  document.getElementById('cancel-edit-btn').classList.remove('hidden');
}

async function deleteProperty(id) {
  AppClient.hideAlert('admin-alert');
  try {
    await AppClient.api(`/api/properties/${id}`, { method: 'DELETE' });
    AppClient.showAlert('admin-alert', 'success', 'Property deleted.');
    await loadAdminProperties();
  } catch (err) {
    AppClient.showAlert('admin-alert', 'error', err.message);
  }
}

async function loadAdminProperties() {
  const res = await AppClient.api('/api/properties');
  cachedProperties = res.data.properties || [];
  const tbody = document.getElementById('admin-properties-body');

  tbody.innerHTML = cachedProperties.map((p) => `
    <tr>
      <td class="px-4 py-3">
        <div class="font-semibold text-slate-900">${AppClient.escapeHtml(p.title)}</div>
        <div class="text-xs text-slate-500">${AppClient.escapeHtml(p.location)}</div>
      </td>
      <td class="px-4 py-3">${AppClient.formatNaira(p.price_per_unit)}</td>
      <td class="px-4 py-3">${Number(p.available_units).toLocaleString()} / ${Number(p.total_units).toLocaleString()}</td>
      <td class="px-4 py-3 uppercase text-xs font-semibold">${AppClient.escapeHtml(p.status)}</td>
      <td class="px-4 py-3 space-x-2">
        <button type="button" onclick="editProperty(${p.id})" class="text-blue-600 font-medium hover:underline">Edit</button>
        <button type="button" onclick="deleteProperty(${p.id})" class="text-rose-600 font-medium hover:underline">Delete</button>
      </td>
    </tr>
  `).join('');
}

document.addEventListener('DOMContentLoaded', async () => {
  if (!AppClient.requireAuth()) return;
  try {
    const me = await AppClient.api('/api/auth/me');
    if (me.data.user.role !== 'admin') {
      document.getElementById('admin-restricted').classList.remove('hidden');
      return;
    }
    document.getElementById('admin-panel').classList.remove('hidden');
    await loadAdminProperties();
  } catch (err) {
    AppClient.showAlert('admin-alert', 'error', err.message);
  }
});

document.getElementById('property-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  AppClient.hideAlert('admin-alert');
  const editId = document.getElementById('edit-id').value;
  const payload = {
    title: document.getElementById('title').value.trim(),
    location: document.getElementById('location').value.trim(),
    description: document.getElementById('description').value.trim(),
    total_value: parseInt(document.getElementById('total_value').value, 10),
    price_per_unit: parseInt(document.getElementById('price_per_unit').value, 10),
    total_units: parseInt(document.getElementById('total_units').value, 10),
    available_units: parseInt(document.getElementById('available_units').value, 10),
    expected_annual_return: parseFloat(document.getElementById('expected_annual_return').value),
    status: document.getElementById('status').value,
  };

  try {
    if (editId) {
      await AppClient.api(`/api/properties/${editId}`, {
        method: 'PUT',
        body: JSON.stringify(payload),
      });
      AppClient.showAlert('admin-alert', 'success', 'Property updated successfully.');
    } else {
      await AppClient.api('/api/properties', {
        method: 'POST',
        body: JSON.stringify(payload),
      });
      AppClient.showAlert('admin-alert', 'success', 'Property created successfully.');
    }
    resetForm();
    await loadAdminProperties();
  } catch (err) {
    AppClient.showAlert('admin-alert', 'error', err.message);
  }
});
</script>
@endpush
