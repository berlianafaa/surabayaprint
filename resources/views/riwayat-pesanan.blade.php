@extends('layouts.app')

@section('title', 'Riwayat Pesanan - SurabayaPrint')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/riwayat-pesanan.css') }}">
@endpush

@section('content')
    <section class="order-history-page">
        <div class="container">
            <div class="order-history-heading">
                <p class="order-history-breadcrumb">Akun Saya <i class="bi bi-chevron-right"></i> <span>Riwayat Pesanan</span></p>
                <h1>Riwayat Pesanan</h1>
            </div>

            <section class="order-summary-card" aria-labelledby="order-summary-title">
                <div class="order-summary-heading">
                    <p>Ringkasan</p>
                    <h2 id="order-summary-title">Aktivitas Pesanan</h2>
                </div>

                <div class="order-summary-grid">
                    <article class="order-summary-item order-summary-total">
                        <span class="order-summary-icon"><i class="bi bi-bag-check"></i></span>
                        <div>
                            <strong>0</strong>
                            <span>Total Pesanan</span>
                        </div>
                    </article>

                    <article class="order-summary-item order-summary-complete">
                        <span class="order-summary-icon"><i class="bi bi-check2-circle"></i></span>
                        <div>
                            <strong>0</strong>
                            <span>Pesanan Selesai</span>
                        </div>
                    </article>

                    <article class="order-summary-item order-summary-process">
                        <span class="order-summary-icon"><i class="bi bi-arrow-repeat"></i></span>
                        <div>
                            <strong>0</strong>
                            <span>Sedang Diproses</span>
                        </div>
                    </article>

                    <article class="order-summary-item order-summary-cancelled">
                        <span class="order-summary-icon"><i class="bi bi-x-circle"></i></span>
                        <div>
                            <strong>0</strong>
                            <span>Pesanan Dibatalkan</span>
                        </div>
                    </article>
                </div>
            </section>

            <section class="order-list-card">
                <div class="order-list-empty">
                    <span><i class="bi bi-receipt"></i></span>
                    <h2>Belum ada riwayat pesanan</h2>
                    <p>Pesanan yang Anda buat akan tampil di halaman ini.</p>
                    <a href="{{ route('cetak') }}" class="order-list-btn">Mulai Pesan</a>
                </div>
            </section>
        </div>
    </section>
@endsection