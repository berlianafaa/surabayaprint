@props(['showActions' => auth()->check()])

@php
    $isAdmin = auth()->user()?->role === 'admin';
    $isPartner = auth()->user()?->role === 'mitra';
    $homeUrl = $isAdmin
        ? route('admin.dashboard')
        : ($isPartner ? route('partner.dashboard') : (auth()->check() ? route('beranda') : route('welcome')));
@endphp

<nav class="site-navbar">
    <div class="container nav-inner">
        <a href="{{ $homeUrl }}" class="brand-logo" aria-label="SurabayaPrint Beranda">
            <img src="{{ asset('images/surabayaprint-logo.png') }}" alt="SurabayaPrint" class="brand-logo-img">
            <span class="brand-text">SurabayaPrint</span>
        </a>

            <button class="nav-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Buka menu navigasi">
                <i class="bi bi-list"></i>
            </button>

            <div class="collapse navbar-collapse-custom" id="mainNavbar">
                <ul class="nav-menu">
                    @if ($isAdmin)
                        <li><a href="{{ route('admin.dashboard') }}" class="nav-link-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard Admin</a></li>
                        <li><a href="{{ route('admin.customers.index') }}" class="nav-link-item {{ request()->routeIs('admin.customers.*') ? 'active' : '' }}">Kelola Pelanggan</a></li>
                        <li><a href="{{ route('admin.partners.index') }}" class="nav-link-item {{ request()->routeIs('admin.partners.*') ? 'active' : '' }}">Kelola Mitra</a></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="nav-link-item border-0 bg-transparent">Keluar</button>
                            </form>
                        </li>
                    @elseif ($isPartner)
                        <li><a href="{{ route('partner.dashboard') }}" class="nav-link-item {{ request()->routeIs('partner.dashboard') ? 'active' : '' }}">Dashboard Mitra</a></li>
                        @if (auth()->user()?->partnerProfile?->approval_status === 'approved' && auth()->user()?->partnerProfile?->setup_completed_at)
                            <li><a href="{{ route('mitra.orders.index') }}" class="nav-link-item {{ request()->routeIs('mitra.orders.*') ? 'active' : '' }}">Pesanan Masuk</a></li>
                        @endif
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="nav-link-item border-0 bg-transparent">Keluar</button>
                            </form>
                        </li>
                    @else
                        <li><a href="{{ auth()->check() ? route('beranda') : route('welcome') }}" class="nav-link-item {{ request()->routeIs('beranda', 'welcome') ? 'active' : '' }}">Beranda</a></li>
                        <li><a href="{{ route('cetak') }}" class="nav-link-item {{ request()->routeIs('cetak') ? 'active' : '' }}">Pesan</a></li>
                        <li><a href="{{ route('tentang-kami') }}" class="nav-link-item {{ request()->routeIs('tentang-kami') ? 'active' : '' }}">Tentang Kami</a></li>
                    @endif
                </ul>

                @if ($showActions)
                    <div class="nav-actions">
                            <button type="button" class="icon-btn" id="cartBtn" aria-label="Keranjang" title="Keranjang">
                                <i class="bi bi-cart3"></i>
                                <span class="cart-badge" data-cart-count style="display:none;">0</span>
                            </button>
                            <a href="{{ route('chat') }}" class="icon-btn {{ request()->routeIs('chat') ? 'active' : '' }}" aria-label="Chat" title="Chat">
                                <i class="bi bi-chat-dots"></i>
                            </a>
                            <button type="button" class="icon-btn" aria-label="Notifikasi">
                                <i class="bi bi-bell"></i>
                                @if (auth()->user()->unreadNotifications()->exists())
                                    <span class="notif-dot" aria-hidden="true"></span>
                                @endif
                            </button>
                            <a href="{{ route('profil') }}" class="profile-chip" aria-label="Profil pengguna">
                                <span class="avatar">{{ strtoupper(substr(auth()->user()->name ?? auth()->user()->username ?? 'U', 0, 1)) }}</span>
                                <span class="profile-name">{{ auth()->user()->name ?? auth()->user()->username ?? 'Pengguna' }}</span>
                            </a>
                        </div>
                @endif
            </div>
        </div>
    </nav>

    @if ($showActions)
    <div class="offcanvas offcanvas-end cart-offcanvas" tabindex="-1" id="cartOffcanvas" aria-labelledby="cartOffcanvasLabel"
        data-customer-name="{{ auth()->user()->name ?? auth()->user()->username ?? 'Pengguna' }}"
        data-customer-address="{{ auth()->user()->address ?? '' }}"
        data-order-submit-url="{{ route('orders.store') }}"
        data-csrf-token="{{ csrf_token() }}">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title" id="cartOffcanvasLabel"><i class="bi bi-cart3 me-2"></i>Keranjang Pesanan</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column">
            <div id="cartEmpty" class="cart-empty" style="display:none;">
                <i class="bi bi-bag"></i>
                <p>Keranjang Anda masih kosong.</p>
            </div>
            <div class="cart-selection-toolbar" id="cartSelectionToolbar" style="display:none;">
                <label>
                    <input type="checkbox" id="cartSelectAll">
                    <span>Pilih Semua</span>
                </label>
                <span id="cartSelectedCount">0 pesanan dipilih</span>
            </div>
            <div id="cartItems" class="cart-items"></div>
            <div id="cartFooter" class="cart-footer mt-auto" style="display:none;">
                <div class="cart-total-row">
                    <span>Total Dipilih<small class="d-block text-muted">Ongkir dihitung sekali per mitra</small></span>
                    <strong id="cartTotal">Rp0</strong>
                </div>
                <button type="button" class="cart-order-btn" id="cartOrderBtn">Pesan Sekarang</button>
                <button type="button" class="cart-clear-btn" id="cartClearBtn">Kosongkan Keranjang</button>
            </div>
        </div>
    </div>

    <div class="modal fade cart-checkout-modal" id="cartCheckoutModal" tabindex="-1" aria-labelledby="cartCheckoutModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header cart-checkout-header">
                    <div>
                        <span class="cart-checkout-step" id="cartCheckoutStep">Tinjau Pengajuan</span>
                        <h5 class="modal-title" id="cartCheckoutModalLabel">Invoice Pesanan</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body" id="cartInvoiceStep">
                    <div class="cart-invoice-section">
                        <h6>Informasi Pelanggan</h6>
                        <div class="cart-invoice-grid">
                            <div class="cart-invoice-field">
                                <label for="checkoutCustomerName">Nama Pelanggan</label>
                                <input type="text" id="checkoutCustomerName" value="{{ auth()->user()->name ?? auth()->user()->username ?? '' }}">
                            </div>
                            <div class="cart-invoice-field">
                                <label for="checkoutCustomerAddress">Alamat Pelanggan</label>
                                <textarea id="checkoutCustomerAddress" rows="2">{{ auth()->user()->address ?? '' }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="cart-invoice-section">
                        <h6>Detail Pesanan</h6>
                        <div id="checkoutItems" class="checkout-items"></div>
                        <div id="checkoutTotals" class="checkout-totals"></div>
                    </div>

                    <div class="cart-invoice-grid">
                        <div class="cart-invoice-field">
                            <label for="checkoutNote">Catatan Tambahan</label>
                            <textarea id="checkoutNote" rows="3" placeholder="Contoh: jilid lakban, bolak-balik, atau permintaan khusus"></textarea>
                        </div>
                    </div>
                    <div class="cart-checkout-feedback" id="cartCheckoutFeedback" role="alert" style="display:none;"></div>
                </div>

                <div class="modal-footer cart-checkout-footer">
                    <button type="button" class="cart-checkout-next" id="cartCheckoutSubmit">Ajukan Pesanan</button>
                </div>
            </div>
        </div>
    </div>
    @endif