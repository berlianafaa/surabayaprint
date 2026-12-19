<?php
if (auth()->user()?->role === 'admin') {
    $navLinks = [
        ['label' => 'Dashboard Admin', 'href' => route('admin.dashboard')],
        ['label' => 'Kelola Pelanggan', 'href' => route('admin.customers.index')],
        ['label' => 'Kelola Mitra', 'href' => route('admin.partners.index')],
    ];
} else {
    $navLinks = [
        ['label' => 'Beranda', 'href' => auth()->check() ? route('beranda') : route('welcome')],
        ['label' => 'Pesan', 'href' => route('cetak')],
    ];

    if (auth()->check() && ! request()->routeIs('register')) {
        $navLinks[] = ['label' => 'Profil', 'href' => route('profil')];
    }

    $navLinks[] = ['label' => 'Tentang Kami', 'href' => route('tentang-kami')];
    $navLinks[] = ['label' => 'Bantuan', 'href' => url('/bantuan')];
}
?>
<footer class="site-footer">
    <div class="container">
        <div class="footer-top">
            <div class="footer-brand">
                <a href="{{ auth()->user()?->role === 'admin' ? route('admin.dashboard') : (auth()->check() ? route('beranda') : route('welcome')) }}" class="brand-logo footer-logo">
                    <img src="{{ asset('images/surabayaprint-logo.png') }}" alt="SurabayaPrint" class="brand-logo-img brand-logo-img-footer">
                    <span class="brand-text">SurabayaPrint</span>
                </a>
                <p class="footer-slogan">Solusi cetak dokumen dan foto tanpa ribet, langsung dari rumah.</p>
            </div>

            <div class="footer-links">
                @foreach ($navLinks as $link)
                    <a href="{{ $link['href'] }}" @if (!empty($link['target'])) target="{{ $link['target'] }}" rel="noopener noreferrer" @endif>{{ $link['label'] }}</a>
                @endforeach
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; {{ date('Y') }} SurabayaPrint. Semua hak dilindungi.</p>
        </div>
    </div>
</footer>
