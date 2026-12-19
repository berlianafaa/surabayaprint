@extends('layouts.admin')

@section('title', 'Dashboard Admin - SurabayaPrint')

@section('content')
    <section class="admin-page">
        <div class="container">
            <header class="admin-page-header">
                <div>
                    <span class="admin-eyebrow">Panel administrasi</span>
                    <h1>Dashboard Admin</h1>
                    <p>Kelola akun pelanggan dan mitra percetakan SurabayaPrint.</p>
                </div>
            </header>

            <div class="admin-stat-grid">
                <a class="admin-stat-card" href="{{ route('admin.customers.index') }}" aria-label="Lihat daftar pelanggan">
                    <span>Total Pelanggan</span>
                    <strong>{{ number_format($customerCount) }}</strong>
                    <span class="admin-stat-action">Lihat data pelanggan <i class="bi bi-arrow-up-right"></i></span>
                </a>
                <a class="admin-stat-card" href="{{ route('admin.partners.index') }}" aria-label="Lihat daftar mitra percetakan">
                    <span>Total Mitra</span>
                    <strong>{{ number_format($partnerCount) }}</strong>
                    <span class="admin-stat-action">Lihat data mitra <i class="bi bi-arrow-up-right"></i></span>
                </a>
                <a class="admin-stat-card admin-stat-pending" href="{{ route('admin.partners.index', ['status' => 'pending']) }}" aria-label="Lihat mitra yang menunggu persetujuan">
                    <span>Menunggu Persetujuan</span>
                    <strong>{{ number_format($pendingPartnerCount) }}</strong>
                    <span class="admin-stat-action">Tinjau mitra <i class="bi bi-arrow-up-right"></i></span>
                </a>
                <a class="admin-stat-card admin-stat-approved" href="{{ route('admin.partners.index', ['status' => 'approved']) }}" aria-label="Lihat mitra yang disetujui">
                    <span>Mitra Disetujui</span>
                    <strong>{{ number_format($approvedPartnerCount) }}</strong>
                    <span class="admin-stat-action">Lihat mitra <i class="bi bi-arrow-up-right"></i></span>
                </a>
            </div>

            <div class="admin-section-heading">
                <div>
                    <h2>Pengelolaan Akun</h2>
                    <p>Pilih data yang ingin Anda tinjau atau perbarui.</p>
                </div>
            </div>
            <div class="admin-management-grid">
                <a class="admin-management-card" href="{{ route('admin.customers.index') }}">
                    <span class="admin-management-icon"><i class="bi bi-people"></i></span>
                    <span>
                        <strong>Pelanggan</strong>
                        <small>Cari, edit, atau nonaktifkan akun pelanggan.</small>
                    </span>
                    <i class="bi bi-arrow-up-right"></i>
                </a>
                <a class="admin-management-card" href="{{ route('admin.partners.index') }}">
                    <span class="admin-management-icon"><i class="bi bi-shop"></i></span>
                    <span>
                        <strong>Mitra Percetakan</strong>
                        <small>Perbarui data usaha dan tinjau pendaftaran mitra.</small>
                    </span>
                    <i class="bi bi-arrow-up-right"></i>
                </a>
            </div>
        </div>
    </section>
@endsection
