<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda - SurabayaPrint</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app-home.css') }}">
    <link rel="stylesheet" href="{{ asset('css/navbar.css') }}">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
</head>
<body>
    <x-navbar :show-actions="request()->routeIs('beranda') && auth()->user()?->role === 'pelanggan'" />
    

    <main class="page-main">
        @if (auth()->user()?->role === 'mitra')
            @php
                $partnerApprovalStatus = auth()->user()->partnerProfile?->approval_status;
            @endphp
            @if ($partnerApprovalStatus !== 'approved')
                <div class="container pt-3">
                    <div class="alert alert-warning mb-0" role="status">
                        @if ($partnerApprovalStatus === 'rejected')
                            Pendaftaran mitra Anda belum disetujui. Silakan hubungi administrator untuk informasi lebih lanjut.
                        @else
                            Pendaftaran mitra Anda sedang menunggu persetujuan administrator. Fitur pengelolaan pesanan tersedia setelah akun disetujui.
                        @endif
                    </div>
                </div>
            @endif
        @endif

        <section class="hero-section">
            <div class="container hero-grid">
                <div class="hero-content">
                    <span class="hero-badge"><i class="bi bi-lightning-charge-fill"></i> Cetak mudah dari mana saja</span>
                    <h1>Butuh print? Nggak perlu keluar rumah!</h1>
                    <p>SurabayaPrint membantu Anda mencetak dokumen, foto, dan kebutuhan pendukung lainnya dengan mudah. Unggah file, pilih mitra percetakan, lalu tentukan pengambilan atau pengantaran sesuai kebutuhan.</p>
                    <div class="hero-actions">
                        <a href="{{ route('cetak') }}" class="btn btn-primary-main">Mulai Pesan Cetak</a>
                        <a href="#mitra" class="btn btn-secondary-main">Lihat Mitra</a>
                    </div>
                </div>
                <div class="hero-visual">
                    <div class="hero-card">
                        <div class="hero-card-icon"><i class="bi bi-file-earmark-arrow-up"></i></div>
                        <h3>Pesan dalam hitungan menit</h3>
                        <p>Proses pemesanan yang jelas, cepat, dan nyaman untuk kebutuhan harian maupun bisnis.</p>
                        <ul class="hero-points">
                            <li><i class="bi bi-check-circle-fill"></i> Unggah dokumen dengan mudah</li>
                            <li><i class="bi bi-check-circle-fill"></i> Pilih mitra terpercaya di Surabaya</li>
                            <li><i class="bi bi-check-circle-fill"></i> Pantau status pesanan secara langsung</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <section class="section-block services-section">
            <div class="container">
                <div class="section-head">
                    <h2>Layanan yang Tersedia</h2>
                    <p>Pilih layanan cetak sesuai kebutuhan Anda dengan proses yang praktis dan transparan.</p>
                </div>
                <div class="services-grid">
                    <article class="service-card">
                        <div class="service-icon"><i class="bi bi-file-earmark-text"></i></div>
                        <h3>Print Dokumen</h3>
                        <p>Untuk tugas, makalah, formulir, dan berbagai dokumen penting lainnya.</p>
                    </article>
                    <article class="service-card">
                        <div class="service-icon"><i class="bi bi-image"></i></div>
                        <h3>Print Foto</h3>
                        <p>Untuk foto dan kebutuhan cetak gambar dengan hasil yang rapi.</p>
                    </article>
                    <article class="service-card">
                        <div class="service-icon"><i class="bi bi-archive"></i></div>
                        <h3>Perlengkapan Lainnya</h3>
                        <p>Map, sampul, solasi, materai, dan kebutuhan pendukung lainnya.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="section-block section-soft">
            <div class="container">
                <div class="section-head">
                    <h2>Cara Pemesanan</h2>
                    <p>Tiga langkah sederhana untuk menyelesaikan pesanan cetak Anda.</p>
                </div>
                <div class="steps-grid">
                    <article class="step-card">
                        <span class="step-number">1</span>
                        <h3>Unggah dokumen</h3>
                        <p>Pilih file yang ingin dicetak dan lengkapi detail kebutuhan Anda.</p>
                    </article>
                    <article class="step-card">
                        <span class="step-number">2</span>
                        <h3>Pilih mitra dan pembayaran</h3>
                        <p>Tentukan mitra percetakan, metode pembayaran, dan konfirmasi pesanan.</p>
                    </article>
                    <article class="step-card">
                        <span class="step-number">3</span>
                        <h3>Ambil atau antar pesanan</h3>
                        <p>Pesanan dapat diambil langsung atau diantar sesuai pilihan yang tersedia.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="section-block" id="mitra">
            <div class="container">
                <div class="section-head">
                    <h2>Mitra Percetakan di Surabaya</h2>
                    <p>Temukan mitra percetakan terdekat dengan informasi yang jelas dan mudah diakses.</p>
                </div>
                <div class="partners-grid">
                    @forelse ($partners as $partner)
                        <article class="partner-card">
                            <div class="partner-top">
                                <h3>{{ $partner['name'] }}</h3>
                                <span class="partner-location"><i class="bi bi-geo-alt-fill"></i> {{ $partner['location'] }}</span>
                            </div>
                            <p class="partner-address">{{ $partner['address'] }}</p>
                            <p class="partner-hours"><i class="bi bi-clock"></i> Jam operasional: {{ $partner['hours'] }}</p>
                            <a href="{{ route('cetak') }}" class="btn btn-outline-main">Lihat Mitra</a>
                        </article>
                    @empty
                        <div class="partner-card">
                            <h3>Belum ada mitra yang tersedia</h3>
                            <p class="partner-address">Mitra yang telah disetujui dan melengkapi profil usaha akan muncul di sini.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="section-block about-section">
            <div class="container">
                <div class="about-panel">
                    <div class="about-content">
                        <span class="about-label">Tentang SurabayaPrint</span>
                        <h2>Memudahkan kebutuhan cetak untuk semua kalangan</h2>
                        <p>SurabayaPrint hadir untuk menghubungkan pelanggan dengan mitra percetakan di Surabaya melalui platform yang sederhana, jelas, dan mudah digunakan. Kami membantu Anda menghemat waktu, memantau pesanan dengan nyaman, serta mendapatkan layanan cetak sesuai kebutuhan tanpa harus keluar rumah.</p>
                    </div>
                    <div class="about-highlights">
                        <div class="about-item">
                            <i class="bi bi-bullseye"></i>
                            <div>
                                <strong>Fokus pada kemudahan</strong>
                                <span>Alur pemesanan dirancang ringkas agar mudah dipahami.</span>
                            </div>
                        </div>
                        <div class="about-item">
                            <i class="bi bi-people"></i>
                            <div>
                                <strong>Mendukung mitra lokal</strong>
                                <span>Memberi ruang bagi penyedia percetakan untuk menjangkau lebih banyak pelanggan.</span>
                            </div>
                        </div>
                        <div class="about-item">
                            <i class="bi bi-shield-check"></i>
                            <div>
                                <strong>Informasi yang jelas</strong>
                                <span>Status, layanan, dan detail mitra ditampilkan secara transparan.</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    @include('components.footer')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/cart.js') }}"></script>
</body>
</html>
