@extends('layouts.app')

@section('title', 'Log In — PropShare')

@section('content')
<div class="max-w-md mx-auto bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
    <h1 class="text-2xl font-bold text-slate-900 mb-1">Welcome Back</h1>
    <p class="text-sm text-slate-600 mb-6">Sign in with your account to access your wallet and investments.</p>

    <div id="login-alert" class="hidden"></div>

    <form id="login-form" class="space-y-4">
        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
            <input id="email" type="email" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none" placeholder="investor@propertyinvestments.test">
        </div>
        <div>
            <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
            <input id="password" type="password" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none" placeholder="••••••••">
        </div>
        <button id="login-btn" type="submit" class="w-full py-2.5 rounded-lg bg-slate-900 text-white font-semibold hover:bg-slate-800 transition">
            Log In
        </button>
    </form>

    <div class="mt-6 pt-5 border-t border-slate-200">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-2">Seeded Local Demo Logins</p>
        <div class="grid grid-cols-2 gap-2">
            <button type="button" onclick="fillDemo('investor@propertyinvestments.test', 'InvestorPass123!')" class="px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 text-xs font-medium text-slate-700 hover:bg-slate-100">
                Fill Investor Demo
            </button>
            <button type="button" onclick="fillDemo('admin@propertyinvestments.test', 'AdminPass123!')" class="px-3 py-2 rounded-lg border border-amber-200 bg-amber-50 text-xs font-medium text-amber-800 hover:bg-amber-100">
                Fill Admin Demo
            </button>
        </div>
    </div>

    <p class="text-center text-sm text-slate-600 mt-6">
        Don't have an account? <a href="/register" class="text-emerald-600 font-semibold hover:underline">Register</a>
    </p>
</div>
@endsection

@push('scripts')
<script>
function fillDemo(email, password) {
  document.getElementById('email').value = email;
  document.getElementById('password').value = password;
}

document.getElementById('login-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  AppClient.hideAlert('login-alert');
  const btn = document.getElementById('login-btn');
  btn.disabled = true;
  btn.textContent = 'Signing in...';

  try {
    const res = await AppClient.api('/api/auth/login', {
      method: 'POST',
      skipAuthRedirect: true,
      body: JSON.stringify({
        email: document.getElementById('email').value.trim(),
        password: document.getElementById('password').value,
      }),
    });

    AppClient.setSession(res.data.token, res.data.user);
    window.location.href = res.data.user.role === 'admin' ? '/admin/properties' : '/dashboard';
  } catch (err) {
    AppClient.showAlert('login-alert', 'error', err.message);
  } finally {
    btn.disabled = false;
    btn.textContent = 'Log In';
  }
});
</script>
@endpush
