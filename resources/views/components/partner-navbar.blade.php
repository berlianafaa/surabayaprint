<nav class="site-navbar role-navbar">
    <div class="container nav-inner">
        <a href="{{ route('partner.dashboard') }}" class="brand-logo" aria-label="Portal Mitra SurabayaPrint">
            <img src="{{ asset('images/surabayaprint-logo.png') }}" alt="SurabayaPrint" class="brand-logo-img">
            <span class="brand-text">Portal Mitra</span>
        </a>

        <button class="nav-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#partnerNavbar" aria-controls="partnerNavbar" aria-expanded="false" aria-label="Buka menu navigasi">
            <i class="bi bi-list"></i>
        </button>

        <div class="collapse navbar-collapse-custom" id="partnerNavbar">
            <ul class="nav-menu">
                <li><a href="{{ route('partner.dashboard') }}" class="nav-link-item {{ request()->routeIs('partner.dashboard') ? 'active' : '' }}">Dashboard Mitra</a></li>
                @if (auth()->user()?->partnerProfile?->approval_status === 'approved' && auth()->user()?->partnerProfile?->setup_completed_at)
                    <li><a href="{{ route('mitra.orders.index') }}" class="nav-link-item {{ request()->routeIs('mitra.orders.*') ? 'active' : '' }}">Pesanan Masuk</a></li>
                    <li><a href="{{ route('partner.chat') }}" class="nav-link-item {{ request()->routeIs('partner.chat', 'orders.chat') ? 'active' : '' }}">Chat Pelanggan</a></li>
                @endif
            </ul>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="nav-link-item border-0 bg-transparent">Keluar</button>
            </form>
        </div>
    </div>
</nav>
