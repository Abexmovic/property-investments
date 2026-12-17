<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'PropShare — Fractional Property Investments')</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex flex-col">
    <nav class="bg-slate-900 text-white border-b border-slate-800">
        <div class="max-w-6xl mx-auto px-4 sm:px-6">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center gap-6">
                    <a href="/" class="flex items-center gap-2 font-bold text-lg tracking-tight">
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-emerald-500 text-slate-950 font-extrabold">P</span>
                        <span>PropShare</span>
                    </a>
                    <div id="nav-auth" class="hidden md:flex items-center gap-4 text-sm font-medium text-slate-300">
                        <a href="/dashboard" class="hover:text-white transition">Dashboard</a>
                        <a href="/properties" class="hover:text-white transition">Properties</a>
                        <a href="/wallet" class="hover:text-white transition">Wallet</a>
                        <a href="/investments" class="hover:text-white transition">My Investments</a>
                        <a id="nav-admin-link" href="/admin/properties" class="hidden px-2.5 py-1 rounded bg-amber-500/20 text-amber-300 hover:bg-amber-500/30 transition">Admin</a>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <div id="nav-guest" class="flex items-center gap-2 text-sm">
                        <a href="/login" class="px-3 py-1.5 rounded-lg text-slate-200 hover:bg-slate-800 transition">Log In</a>
                        <a href="/register" class="px-3.5 py-1.5 rounded-lg bg-emerald-500 text-slate-950 font-semibold hover:bg-emerald-400 transition">Register</a>
                    </div>
                    <div id="nav-user-controls" class="hidden md:flex items-center gap-3 text-sm">
                        <span id="nav-user-name" class="text-slate-300"></span>
                        <button onclick="AppClient.logout()" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 transition">Logout</button>
                    </div>
                    <button id="mobile-menu-btn" type="button" class="md:hidden p-2 rounded-lg text-slate-300 hover:bg-slate-800" aria-label="Menu">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <div id="mobile-menu" class="hidden md:hidden border-t border-slate-800 px-4 py-3 space-y-2 text-sm">
            <a href="/dashboard" class="block py-1.5 text-slate-200 hover:text-white">Dashboard</a>
            <a href="/properties" class="block py-1.5 text-slate-200 hover:text-white">Properties</a>
            <a href="/wallet" class="block py-1.5 text-slate-200 hover:text-white">Wallet</a>
            <a href="/investments" class="block py-1.5 text-slate-200 hover:text-white">My Investments</a>
            <a id="mobile-admin-link" href="/admin/properties" class="hidden block py-1.5 text-amber-300">Admin Properties</a>
            <button onclick="AppClient.logout()" class="block w-full text-left py-1.5 text-rose-300">Logout</button>
        </div>
    </nav>

    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 py-8">
        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white py-4 text-center text-xs text-slate-500">
        PropShare Fractional Property Investment API &amp; Demo Frontend — Mock Payment Provider Enabled
    </footer>

    <script src="/js/app-client.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', async () => {
            const user = await AppClient.syncNavbar();
            const controls = document.getElementById('nav-user-controls');
            if (user && controls) {
                controls.classList.remove('hidden');
                controls.classList.add('flex');
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
