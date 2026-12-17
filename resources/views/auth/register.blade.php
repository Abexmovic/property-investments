@extends('layouts.app')

@section('title', 'Register — PropShare')

@section('content')
<div class="max-w-md mx-auto bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
    <h1 class="text-2xl font-bold text-slate-900 mb-1">Create Account</h1>
    <p class="text-sm text-slate-600 mb-6">Register to receive a Naira wallet and start co-owning properties.</p>

    <div id="register-alert" class="hidden"></div>

    <form id="register-form" class="space-y-4">
        <div>
            <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Full Name</label>
            <input id="name" type="text" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none" placeholder="Adaeze Investor">
        </div>
        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
            <input id="email" type="email" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none" placeholder="you@example.com">
        </div>
        <div>
            <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password (min 8 characters)</label>
            <input id="password" type="password" minlength="8" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none">
        </div>
        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">Confirm Password</label>
            <input id="password_confirmation" type="password" minlength="8" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none">
        </div>
        <button id="register-btn" type="submit" class="w-full py-2.5 rounded-lg bg-emerald-600 text-white font-semibold hover:bg-emerald-500 transition">
            Create Account
        </button>
    </form>

    <p class="text-center text-sm text-slate-600 mt-6">
        Already registered? <a href="/login" class="text-emerald-600 font-semibold hover:underline">Log In</a>
    </p>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('register-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  AppClient.hideAlert('register-alert');
  const btn = document.getElementById('register-btn');
  btn.disabled = true;
  btn.textContent = 'Creating account...';

  try {
    const res = await AppClient.api('/api/auth/register', {
      method: 'POST',
      skipAuthRedirect: true,
      body: JSON.stringify({
        name: document.getElementById('name').value.trim(),
        email: document.getElementById('email').value.trim(),
        password: document.getElementById('password').value,
        password_confirmation: document.getElementById('password_confirmation').value,
      }),
    });

    AppClient.setSession(res.data.token, res.data.user);
    window.location.href = '/dashboard';
  } catch (err) {
    AppClient.showAlert('register-alert', 'error', err.message);
  } finally {
    btn.disabled = false;
    btn.textContent = 'Create Account';
  }
});
</script>
@endpush
