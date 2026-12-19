@extends('layouts.app')

@section('title', 'Tentang Kami - SurabayaPrint')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/tentang-kami.css') }}">
@endpush

@section('content')
<div class="about-page">
    <section class="about-hero">
        <div class="container">
            <div class="about-hero-inner">
                <div>
                    <span class="about-eyebrow"><i class="bi bi-info-circle"></i> Mengenal SurabayaPrint</span>
                    <h1>Cetak Cepat. Pesan Mudah. <span>Hasil Memuaskan.</span></h1>
                    <p>Mulai dari tugas kuliah, dokumen kantor, hingga kebutuhan usaha—SurabayaPrint menghadirkan pengalaman cetak yang praktis, transparan, dan lebih dekat dengan Anda.</p>
                </div>
                <div class="about-hero-card">
                    <div class="icon-wrap"><i class="bi bi-printer"></i></div>
                    <h2>Semua Jadi Lebih Praktis</h2>
                    <p>Pilih mitra, tentukan spesifikasi, dan pantau pesanan dalam satu platform—tanpa antre, tanpa bingung, dan tanpa ribet.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="about-section">
        <div class="container">
            <div class="section-heading">
                <span class="label">Kenali Lebih Dekat</span>
                <h2>Apa Itu <span>SurabayaPrint?</span></h2>
            </div>
            <div class="about-card">
                <p>SurabayaPrint adalah sahabat cetak digital yang menghubungkan Anda dengan mitra percetakan terpercaya di Surabaya. Dari memilih spesifikasi hingga memantau pesanan, semuanya dapat dilakukan dengan mudah—dari mana saja dan kapan saja.</p>
                <p>Baik untuk menyelesaikan tugas, mendukung pekerjaan, maupun mengembangkan usaha, SurabayaPrint membantu kebutuhan cetak Anda berjalan lebih cepat, jelas, dan nyaman.</p>
            </div>
        </div>
    </section>

    <section class="about-section alt">
        <div class="container">
            <div class="section-heading">
                <span class="label">Cerita di Balik Platform</span>
                <h2>Dibuat Untuk <span>Menghapus Kerumitan</span></h2>
            </div>
            <div class="about-card">
                <p>Tugas mendadak, dokumen penting, atau kebutuhan promosi usaha sering kali harus dicetak dalam waktu terbatas. Sayangnya, proses lama—datang langsung, antre, menanyakan harga—sering membuat semuanya terasa lebih melelahkan.</p>
                <p>SurabayaPrint lahir sebagai solusi: satu tempat untuk menemukan mitra cetak, memilih kebutuhan Anda, mengetahui perkiraan biaya, dan mengikuti proses pesanan secara transparan. Kami ingin setiap pengalaman cetak terasa sederhana dan dapat dipercaya.</p>
            </div>
        </div>
    </section>

    <section class="about-section">
        <div class="container">
            <div class="section-heading">
                <span class="label">Komitmen Kami</span>
                <h2>Mencetak Lebih Baik, <span>Untuk Semua</span></h2>
                <p>Setiap fitur SurabayaPrint dirancang untuk menghemat waktu Anda, membangun rasa percaya, dan memberi peluang lebih besar bagi para pelaku percetakan lokal.</p>
            </div>
            <div class="info-grid">
                <div class="info-card">
                    <div class="info-icon"><i class="bi bi-bullseye"></i></div>
                    <h3>Mempermudah Pemesanan</h3>
                    <p>Menyediakan alur pemesanan cetak yang sederhana, cepat, dan mudah dipahami sehingga pengguna dapat memesan layanan cetak tanpa kesulitan.</p>
                </div>
                <div class="info-card">
                    <div class="info-icon"><i class="bi bi-shield-check"></i></div>
                    <h3>Meningkatkan Transparansi</h3>
                    <p>Memberikan informasi yang jelas mengenai mitra, spesifikasi cetak, biaya, dan perkembangan pesanan agar pelanggan merasa lebih tenang.</p>
                </div>
                <div class="info-card">
                    <div class="info-icon"><i class="bi bi-people"></i></div>
                    <h3>Menghubungkan Pelanggan dan Mitra</h3>
                    <p>Menjadi jembatan antara pelanggan yang membutuhkan layanan cetak dengan mitra percetakan lokal di Surabaya.</p>
                </div>
                <div class="info-card">
                    <div class="info-icon"><i class="bi bi-graph-up-arrow"></i></div>
                    <h3>Mendukung Transformasi Digital</h3>
                    <p>Mendorong layanan percetakan lokal untuk beradaptasi dengan kebutuhan digital dan menjangkau lebih banyak pelanggan.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="about-section alt">
        <div class="container">
            <div class="section-heading">
                <span class="label">Manfaat</span>
                <h2>Manfaat SurabayaPrint</h2>
                <p>Platform ini dirancang untuk memberikan nilai bagi pelanggan maupun mitra percetakan.</p>
            </div>
            <div class="info-grid">
                <div class="info-card">
                    <div class="info-icon"><i class="bi bi-person-heart"></i></div>
                    <h3>Manfaat bagi Pelanggan</h3>
                    <ul class="benefit-list">
                        <li><i class="bi bi-check-circle-fill"></i><span>Memesan cetak dengan mudah tanpa harus datang langsung ke tempat percetakan sejak awal.</span></li>
                        <li><i class="bi bi-check-circle-fill"></i><span>Memilih mitra percetakan, spesifikasi, dan metode pengambilan sesuai kebutuhan.</span></li>
                        <li><i class="bi bi-check-circle-fill"></i><span>Mendapatkan informasi biaya yang jelas sebelum melakukan pemesanan.</span></li>
                        <li><i class="bi bi-check-circle-fill"></i><span>Menghemat waktu dan tenaga dalam proses pemesanan cetak.</span></li>
                    </ul>
                </div>
                <div class="info-card">
                    <div class="info-icon green"><i class="bi bi-shop"></i></div>
                    <h3>Manfaat bagi Mitra Percetakan</h3>
                    <ul class="benefit-list">
                        <li><i class="bi bi-check-circle-fill"></i><span>Memperluas jangkauan pelanggan melalui platform digital yang mudah diakses.</span></li>
                        <li><i class="bi bi-check-circle-fill"></i><span>Menerima pesanan secara lebih terstruktur dan terdokumentasi dengan baik.</span></li>
                        <li><i class="bi bi-check-circle-fill"></i><span>Meningkatkan efisiensi pengelolaan pesanan dan layanan pelanggan.</span></li>
                        <li><i class="bi bi-check-circle-fill"></i><span>Mendukung pertumbuhan usaha percetakan lokal di Surabaya.</span></li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section class="slogan-section">
        <div class="container">
            <div class="slogan-card">
                <div class="slogan-content">
                    
                    <h2>Cetak Lebih Mudah, Dekat dengan Anda!</h2>
                    <p>SurabayaPrint berkomitmen menghadirkan layanan cetak yang praktis, terpercaya, dan selalu dekat dengan kebutuhan Anda.</p>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
