<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'POS SaaS') }}</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body class="app-body">
    @php($currentUser = auth()->user())
    @php($productActive = request()->routeIs('products.*', 'categories.*', 'units.*', 'promotions.*'))
    @php($restaurantActive = request()->routeIs('branches.*', 'dining-tables.*'))
    @php($reportActive = request()->routeIs('reports.*', 'expenses.*'))
    @php($tenantName = $currentUser?->tenant?->name ?? config('app.name', 'POS SaaS'))
    @php($roleName = $currentUser?->roles->first()?->name ?? 'Team Member')
    <div class="app-shell">
        <aside class="sidebar" id="appSidebar" aria-label="Navigasi utama">
            <div class="sidebar-head">
                <div class="brand-lockup">
                    <span class="brand-mark">P</span>
                    <span>
                        <strong>{{ $tenantName }}</strong>
                        <small>POS SaaS Core</small>
                    </span>
                </div>
                <button type="button" class="mobile-menu-close" id="mobileMenuClose" aria-label="Tutup navigasi">&times;</button>
            </div>
            <nav>
                <span class="nav-section">Overview</span>
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><span class="nav-icon">01</span><span>Dashboard</span></a>
                <a href="{{ route('passkeys.index') }}" class="{{ request()->routeIs('passkeys.*') ? 'active' : '' }}"><span class="nav-icon">02</span><span>Keamanan Passkey</span></a>
                @if($currentUser?->hasPermission('pos.access') || $currentUser?->hasPermission('kitchen.access'))
                    <span class="nav-section">Operasional</span>
                    @if($currentUser?->hasPermission('pos.access'))
                        <a href="{{ route('pos.index') }}" class="{{ request()->routeIs('pos.*') ? 'active' : '' }}"><span class="nav-icon">03</span><span>POS Kasir</span></a>
                        <a href="{{ route('shifts.index') }}" class="{{ request()->routeIs('shifts.*') ? 'active' : '' }}"><span class="nav-icon">04</span><span>Shift Kasir</span></a>
                    @endif
                    @if($currentUser?->hasPermission('kitchen.access'))
                        <a href="{{ route('kitchen.index') }}" class="{{ request()->routeIs('kitchen.*') ? 'active' : '' }}"><span class="nav-icon">05</span><span>Kitchen Display</span></a>
                    @endif
                @endif
                @if($currentUser?->hasPermission('stocks.manage'))
                    <a href="{{ route('inventory.index') }}" class="{{ request()->routeIs('inventory.*') ? 'active' : '' }}"><span class="nav-icon">06</span><span>Inventory</span></a>
                @endif
                @if($currentUser?->hasPermission('products.manage'))
                    <span class="nav-section">Master Data</span>
                    <a href="{{ route('customers.index') }}" class="{{ request()->routeIs('customers.*') ? 'active' : '' }}"><span class="nav-icon">07</span><span>Customers</span></a>
                    <details class="nav-group" {{ $productActive ? 'open' : '' }}>
                        <summary class="{{ $productActive ? 'active' : '' }}"><span class="nav-icon">08</span><span>Produk & Menu</span></summary>
                        <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.*') ? 'active' : '' }}">Semua Produk</a>
                        <a href="{{ route('categories.index') }}" class="{{ request()->routeIs('categories.*') ? 'active' : '' }}">Kategori</a>
                        <a href="{{ route('units.index') }}" class="{{ request()->routeIs('units.*') ? 'active' : '' }}">Unit</a>
                        <a href="{{ route('promotions.index') }}" class="{{ request()->routeIs('promotions.*') ? 'active' : '' }}">Promo & Diskon</a>
                    </details>
                @endif
                @if($currentUser?->hasPermission('finance.manage'))
                    <a href="{{ route('payment-methods.index') }}" class="{{ request()->routeIs('payment-methods.*') ? 'active' : '' }}"><span class="nav-icon">09</span><span>Metode Pembayaran</span></a>
                @endif
                @if($currentUser?->hasPermission('settings.manage'))
                    <a href="{{ route('settings.edit') }}" class="{{ request()->routeIs('settings.*') ? 'active' : '' }}"><span class="nav-icon">10</span><span>Settings</span></a>
                @endif
                @if($currentUser?->hasPermission('branches.manage'))
                    <details class="nav-group" {{ $restaurantActive ? 'open' : '' }}>
                        <summary class="{{ $restaurantActive ? 'active' : '' }}"><span class="nav-icon">11</span><span>Outlet Restoran</span></summary>
                        <a href="{{ route('branches.index') }}" class="{{ request()->routeIs('branches.*') ? 'active' : '' }}">Cabang</a>
                        <a href="{{ route('dining-tables.index') }}" class="{{ request()->routeIs('dining-tables.*') ? 'active' : '' }}">Meja Restoran</a>
                    </details>
                @endif
                @if($currentUser?->hasPermission('users.manage'))
                    <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.*') ? 'active' : '' }}"><span class="nav-icon">12</span><span>User & Role</span></a>
                @endif
                @if($currentUser?->hasPermission('reports.read'))
                    <span class="nav-section">Analitik</span>
                    <details class="nav-group" {{ $reportActive ? 'open' : '' }}>
                        <summary class="{{ $reportActive ? 'active' : '' }}"><span class="nav-icon">13</span><span>Laporan</span></summary>
                        <a href="{{ route('reports.sales') }}" class="{{ request()->routeIs('reports.sales') ? 'active' : '' }}">Penjualan</a>
                        <a href="{{ route('reports.products') }}" class="{{ request()->routeIs('reports.products') ? 'active' : '' }}">Produk</a>
                        <a href="{{ route('reports.stock-movements') }}" class="{{ request()->routeIs('reports.stock-movements') ? 'active' : '' }}">Stok</a>
                        <a href="{{ route('reports.accounting') }}" class="{{ request()->routeIs('reports.accounting') ? 'active' : '' }}">Jurnal Akuntansi</a>
                        @if($currentUser?->hasPermission('finance.manage'))
                            <a href="{{ route('expenses.index') }}" class="{{ request()->routeIs('expenses.*') ? 'active' : '' }}">Beban Operasional</a>
                        @endif
                    </details>
                @endif
                @if($currentUser?->isSuperAdmin())
                    <span class="nav-section">Platform</span>
                    <a href="{{ route('tenants.index') }}" class="{{ request()->routeIs('tenants.*') ? 'active' : '' }}"><span class="nav-icon">14</span><span>Tenants</span></a>
                    <a href="{{ route('platform.permissions.index') }}" class="{{ request()->routeIs('platform.permissions.*') ? 'active' : '' }}"><span class="nav-icon">15</span><span>Role Permissions</span></a>
                    <a href="{{ route('platform.app-settings.edit') }}" class="{{ request()->routeIs('platform.app-settings.*') ? 'active' : '' }}"><span class="nav-icon">16</span><span>App Settings</span></a>
                    <a href="{{ route('platform.recycle-bin.index') }}" class="{{ request()->routeIs('platform.recycle-bin.*') ? 'active' : '' }}"><span class="nav-icon">17</span><span>Recycle Bin</span></a>
                    <a href="{{ route('platform.activity-logs.index') }}" class="{{ request()->routeIs('platform.activity-logs.*') ? 'active' : '' }}"><span class="nav-icon">18</span><span>Activity Logs</span></a>
                @endif
            </nav>
            <div class="sidebar-profile">
                <span class="profile-avatar">{{ strtoupper(substr($currentUser?->name ?? 'U', 0, 1)) }}</span>
                <span>
                    <strong>{{ $currentUser?->name ?? '-' }}</strong>
                    <small>{{ $roleName }}</small>
                </span>
            </div>
        </aside>
        <button type="button" class="sidebar-backdrop" id="sidebarBackdrop" aria-label="Tutup navigasi" hidden></button>

        <section class="main-area">
            <header class="topbar">
                <div class="topbar-start">
                    <button type="button" class="mobile-menu-button" id="mobileMenuButton" aria-controls="appSidebar" aria-expanded="false" aria-label="Buka navigasi">&#9776;</button>
                    <div class="topbar-context">
                        <strong>{{ $tenantName }}</strong>
                        <small>{{ now()->translatedFormat('l, d M Y') }}</small>
                    </div>
                </div>
                <div class="topbar-center">
                    <label class="global-search">
                        <span>Cari</span>
                        <input type="search" placeholder="Cari menu, produk, laporan..." data-global-search>
                    </label>
                </div>
                <div class="topbar-actions">
                    @if($currentUser?->hasPermission('pos.access'))
                        <a class="btn btn-primary" href="{{ route('pos.index') }}">Buka Kasir</a>
                    @endif
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary">Logout</button>
                    </form>
                </div>
            </header>

            <main class="page-content">
                @if (session('success'))
                    <div class="alert alert-success" data-toast-message="{{ session('success') }}">{{ session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger" data-toast-message="{{ $errors->first() }}" data-toast-type="error">{{ $errors->first() }}</div>
                @endif
                @yield('content')
            </main>
        </section>
    </div>
    <div class="toast-stack" id="toastStack" aria-live="polite"></div>
    <script src="{{ asset('js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
