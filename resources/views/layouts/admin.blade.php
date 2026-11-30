<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <title>@yield('title', 'Admin Agrinova')</title>
    <meta name="robots" content="noindex, nofollow">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-body">
    @php
        $isProductMenuOpen = request()->routeIs('admin.products.*')
            || request()->routeIs('admin.categories.*')
            || request()->routeIs('admin.eduwisata-packages.*')
            || request()->routeIs('admin.trainings.*');

        $isOrderMenuOpen = request()->routeIs('admin.orders.*')
            || request()->routeIs('admin.eduwisata.*')
            || request()->routeIs('admin.training-registrations.*');
    @endphp

    <div class="admin-shell">
        <div class="admin-sidebar-overlay" id="adminSidebarOverlay" hidden></div>
        <aside class="admin-sidebar" id="adminSidebar" aria-label="Navigasi admin">
            <div class="admin-sidebar-head">
                <a href="{{ route('admin.dashboard') }}" class="admin-brand">Agrinova <span>ADMIN</span></a>
                <button type="button" class="admin-sidebar-close" id="adminSidebarClose" aria-label="Tutup sidebar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="22" height="22" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
            </div>

            <nav class="admin-nav" aria-label="Navigasi admin">
                <div class="admin-nav-section">
                    <p class="admin-nav-label">Dashboard</p>
                    <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                        <span>Dashboard</span>
                    </a>
                </div>

                <div class="admin-nav-section">
                    <p class="admin-nav-label">Manajemen Konten</p>
                    <details class="agr-admin-dropdown" {{ $isProductMenuOpen ? 'open' : '' }}>
                        <summary class="agr-admin-dropdown-btn {{ $isProductMenuOpen ? 'is-active' : '' }}">
                            <span class="admin-nav-summary"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h10"/></svg><span>Produk</span></span>
                            <svg class="agr-dropdown-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/></svg>
                        </summary>
                        <div class="agr-admin-tree">
                            <a href="{{ route('admin.products.index') }}" class="{{ request()->routeIs('admin.products.*') ? 'is-active' : '' }}">Buah &amp; Sayur</a>
                            <a href="{{ route('admin.eduwisata-packages.index') }}" class="{{ request()->routeIs('admin.eduwisata-packages.*') ? 'is-active' : '' }}">Eduwisata</a>
                            <a href="{{ route('admin.trainings.index') }}" class="{{ request()->routeIs('admin.trainings.*') ? 'is-active' : '' }}">Pelatihan MPP</a>
                            <a href="{{ route('admin.categories.index') }}" class="{{ request()->routeIs('admin.categories.*') ? 'is-active' : '' }}">Kategori Produk</a>
                        </div>
                    </details>
                    <a href="{{ route('admin.preorders.index') }}" class="{{ request()->routeIs('admin.preorders.*') ? 'is-active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18"/></svg><span>Banner &amp; Pre-order</span></a>
                    <a href="{{ route('admin.gallery.index') }}" class="{{ request()->routeIs('admin.gallery.*') ? 'is-active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg><span>Galeri</span></a>
                    <a href="{{ route('admin.reviews.index') }}" class="{{ request()->routeIs('admin.reviews.*') ? 'is-active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M21 15a3 3 0 0 1-3 3H8l-5 3V6a3 3 0 0 1 3-3h12a3 3 0 0 1 3 3z"/><path d="M8 10h.01M12 10h.01M16 10h.01"/></svg><span>Rating &amp; Komentar</span></a>
                </div>

                <div class="admin-nav-section">
                    <p class="admin-nav-label">Transaksi</p>
                    <a href="{{ route('admin.orders.index') }}" class="{{ request()->routeIs('admin.orders.*') ? 'is-active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M6 2l2 4h8l2-4M5 6h14l-1 14H6z"/><path d="M9 10h6"/></svg><span>Pesanan</span></a>
                    <details class="agr-admin-dropdown" {{ $isOrderMenuOpen ? 'open' : '' }}>
                        <summary class="agr-admin-dropdown-btn {{ $isOrderMenuOpen ? 'is-active' : '' }}">
                            <span class="admin-nav-summary"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg><span>Reservasi</span></span>
                            <svg class="agr-dropdown-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/></svg>
                        </summary>
                        <div class="agr-admin-tree">
                            <a href="{{ route('admin.eduwisata.index') }}" class="{{ request()->routeIs('admin.eduwisata.*') ? 'is-active' : '' }}">Reservasi Eduwisata</a>
                            <a href="{{ route('admin.training-registrations.index') }}" class="{{ request()->routeIs('admin.training-registrations.*') ? 'is-active' : '' }}">Reservasi Pelatihan</a>
                        </div>
                    </details>
                </div>
            </nav>

            <div class="admin-sidebar-footer">
                <p class="admin-nav-label">Preferensi</p>
                <a href="{{ route('admin.settings.edit') }}" class="{{ request()->routeIs('admin.settings.*') ? 'is-active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-1.82 1.82-.06-.06A1.7 1.7 0 0 0 16 18.36a1.7 1.7 0 0 0-1 .64V21h-2.6v-.1A1.7 1.7 0 0 0 11 19.36a1.7 1.7 0 0 0-1.88.34l-.06.06-1.82-1.82.06-.06A1.7 1.7 0 0 0 7.64 16a1.7 1.7 0 0 0-.64-1H5v-2.6h.1A1.7 1.7 0 0 0 6.64 11a1.7 1.7 0 0 0-.34-1.88l-.06-.06 1.82-1.82.06.06A1.7 1.7 0 0 0 10 7.64a1.7 1.7 0 0 0 1-.64V5h2.6v.1A1.7 1.7 0 0 0 15 6.64a1.7 1.7 0 0 0 1.88-.34l.06-.06 1.82 1.82-.06.06A1.7 1.7 0 0 0 18.36 10a1.7 1.7 0 0 0 .64 1H21v2.6h-.1A1.7 1.7 0 0 0 19.4 15z"/></svg><span>Pengaturan</span></a>
                <a href="{{ route('home') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M3 11l9-8 9 8"/><path d="M5 10v11h14V10M9 21v-6h6v6"/></svg><span>Lihat Website</span></a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg><span>Keluar</span></button>
                </form>
            </div>
        </aside>

        <main class="admin-main">
            <header class="admin-topbar">
                <div class="admin-topbar-title">
                    <button type="button" class="admin-sidebar-open" id="adminSidebarOpen" aria-label="Buka sidebar" aria-controls="adminSidebar" aria-expanded="false">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="22" height="22" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div>
                        <span class="eyebrow">Panel operasional</span>
                        <h1>@yield('heading', 'Dashboard')</h1>
                    </div>
                </div>
                <span class="admin-user">{{ auth()->user()->name }}</span>
            </header>

            @if (session('success'))
                <div class="admin-alert admin-alert--success" role="status">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="admin-alert admin-alert--error" role="alert">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="admin-alert admin-alert--error" role="alert">{{ $errors->first() }}</div>
            @endif

            @yield('content')
        </main>
    </div>
    @push('scripts')
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const sidebar = document.getElementById('adminSidebar');
        const overlay = document.getElementById('adminSidebarOverlay');
        const openButton = document.getElementById('adminSidebarOpen');
        const closeButton = document.getElementById('adminSidebarClose');
        const setSidebar = (open) => {
            sidebar?.classList.toggle('is-open', open);
            if (overlay) {
                overlay.hidden = !open;
                overlay.classList.toggle('is-visible', open);
            }
            openButton?.setAttribute('aria-expanded', String(open));
            document.body.style.overflow = open ? 'hidden' : '';
        };
        openButton?.addEventListener('click', () => setSidebar(true));
        closeButton?.addEventListener('click', () => setSidebar(false));
        overlay?.addEventListener('click', () => setSidebar(false));
        sidebar?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => {
            if (window.innerWidth <= 800) setSidebar(false);
        }));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') setSidebar(false);
        });
    });
    </script>
    @endpush
    @stack('scripts')
</body>
</html>