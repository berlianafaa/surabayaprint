<nav class="site-navbar role-navbar">
    <div class="container nav-inner">
        <a href="{{ route('admin.dashboard') }}" class="brand-logo" aria-label="Dashboard Admin SurabayaPrint">
            <img src="{{ asset('images/surabayaprint-logo.png') }}" alt="SurabayaPrint" class="brand-logo-img">
            <span class="brand-text">SurabayaPrint Admin</span>
        </a>

        <button class="nav-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar" aria-controls="adminNavbar" aria-expanded="false" aria-label="Buka menu navigasi">
            <i class="bi bi-list"></i>
        </button>

        <div class="collapse navbar-collapse-custom" id="adminNavbar">
            <ul class="nav-menu">
                <li><a href="{{ route('admin.dashboard') }}" class="nav-link-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard Admin</a></li>
                <li><a href="{{ route('admin.customers.index') }}" class="nav-link-item {{ request()->routeIs('admin.customers.*') ? 'active' : '' }}">Kelola Pelanggan</a></li>
                <li><a href="{{ route('admin.partners.index') }}" class="nav-link-item {{ request()->routeIs('admin.partners.*') ? 'active' : '' }}">Kelola Mitra</a></li>
            </ul>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="nav-link-item border-0 bg-transparent">Keluar</button>
            </form>
        </div>
    </div>
</nav>
