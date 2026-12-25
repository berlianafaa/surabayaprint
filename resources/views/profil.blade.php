@extends('layouts.app')

@section('title', (($activeSection ?? 'profile') === 'history' ? 'Riwayat Pesanan' : 'Profil') . ' - SurabayaPrint')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/profil.css') }}">
@endpush

@section('content')
    @php
        $displayName = auth()->user()->name ?: (auth()->user()->username ?: 'Pengguna');
        $initial = strtoupper(mb_substr($displayName, 0, 1));
        $activeSection = $activeSection ?? 'profile';
        $isHistory = $activeSection === 'history';
        $orders = $orders ?? collect();
        $orderCounts = $orderCounts ?? [];
    @endphp

    <section class="profile-page">
        <div class="container">
            <div class="profile-heading">
                <div>
                    <p class="profile-breadcrumb">Akun Saya <i class="bi bi-chevron-right"></i> <span>{{ $isHistory ? 'Riwayat Pesanan' : 'Profil' }}</span></p>
                    <h1>{{ $isHistory ? 'Riwayat Pesanan' : 'Profil Saya' }}</h1>
                </div>
            </div>

            @if (session('success'))
                <div class="alert alert-success profile-alert" role="alert">
                    <i class="bi bi-check-circle-fill"></i>
                    {{ session('success') }}
                </div>
            @endif

            <div class="profile-layout">
                <aside class="profile-sidebar">
                    <div class="profile-user-card">
                        <div class="profile-avatar-wrap">
                            <div class="profile-avatar" id="profileAvatar">{{ $initial }}</div>
                            <label class="profile-avatar-edit" for="profilePhotoInput" title="Ubah foto profil">
                                <i class="bi bi-camera-fill"></i>
                            </label>
                            <input type="file" id="profilePhotoInput" accept="image/*" hidden>
                        </div>
                        <h2>{{ $displayName }}</h2>
                        <p>{{ '@' . (auth()->user()->username ?: 'pengguna') }}</p>
                    </div>

                    <nav class="profile-menu" aria-label="Menu profil">
                        <a href="{{ route('profil') }}" class="profile-menu-item {{ ! $isHistory ? 'active' : '' }}">
                            <i class="bi bi-person-gear"></i>
                            <span>Edit Profil</span>
                        </a>
                        <a href="{{ route('riwayat-pesanan') }}" class="profile-menu-item {{ $isHistory ? 'active' : '' }}">
                            <i class="bi bi-clock-history"></i>
                            <span>Riwayat Pesanan</span>
                        </a>
                        <a href="{{ route('chat') }}" class="profile-menu-item">
                            <i class="bi bi-headset"></i>
                            <span>Pusat Bantuan</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="profile-menu-item profile-menu-logout">
                                <i class="bi bi-box-arrow-right"></i>
                                <span>Keluar dari Akun</span>
                            </button>
                        </form>
                    </nav>
                </aside>

                <div class="profile-content">
                    @if (! $isHistory)
                    <section class="profile-card personal-card">
                        <div class="profile-card-header">
                            <div>
                                <p class="profile-card-label">Data Akun</p>
                                <h2>Informasi Pribadi</h2>
                            </div>
                            <button type="button" class="profile-edit-btn" data-profile-edit>
                                <i class="bi bi-pencil-square"></i>
                                Edit Profil
                            </button>
                        </div>

                        <div class="personal-grid">
                            <div class="personal-item">
                                <span class="personal-icon"><i class="bi bi-person"></i></span>
                                <div>
                                    <span class="personal-label">Nama Lengkap</span>
                                    <strong id="profileName">{{ $displayName }}</strong>
                                </div>
                            </div>
                            <div class="personal-item">
                                <span class="personal-icon"><i class="bi bi-at"></i></span>
                                <div>
                                    <span class="personal-label">Username</span>
                                    <strong id="profileUsername">{{ auth()->user()->username ?: '-' }}</strong>
                                </div>
                            </div>
                            <div class="personal-item">
                                <span class="personal-icon"><i class="bi bi-envelope"></i></span>
                                <div>
                                    <span class="personal-label">Email</span>
                                    <strong id="profileEmail">{{ auth()->user()->email ?: '-' }}</strong>
                                </div>
                            </div>
                            <div class="personal-item">
                                <span class="personal-icon"><i class="bi bi-phone"></i></span>
                                <div>
                                    <span class="personal-label">Nomor HP</span>
                                    <strong id="profilePhone">{{ auth()->user()->phone ?: '-' }}</strong>
                                </div>
                            </div>
                            <div class="personal-item personal-item-full">
                                <span class="personal-icon"><i class="bi bi-geo-alt"></i></span>
                                <div>
                                    <span class="personal-label">Alamat Lengkap</span>
                                    <strong id="profileAddress">{{ auth()->user()->address ?: '-' }}</strong>
                                </div>
                            </div>
                        </div>
                    </section>
                    @else
                    <section class="profile-card order-summary-card" aria-labelledby="order-summary-title">
                        <div class="profile-card-header">
                            <div>
                                <p class="profile-card-label">Ringkasan</p>
                                <h2 id="order-summary-title">Aktivitas Pesanan</h2>
                            </div>
                        </div>

                        <div class="order-summary-grid">
                            <article class="order-summary-item order-summary-total">
                                <span class="order-summary-icon"><i class="bi bi-bag-check"></i></span>
                                <div><strong>{{ $orderCounts['total'] ?? 0 }}</strong><span>Total Pesanan</span></div>
                            </article>
                            <article class="order-summary-item order-summary-complete">
                                <span class="order-summary-icon"><i class="bi bi-check2-circle"></i></span>
                                <div><strong>{{ $orderCounts['completed'] ?? 0 }}</strong><span>Pesanan Selesai</span></div>
                            </article>
                            <article class="order-summary-item order-summary-process">
                                <span class="order-summary-icon"><i class="bi bi-arrow-repeat"></i></span>
                                <div><strong>{{ $orderCounts['processing'] ?? 0 }}</strong><span>Sedang Diproses</span></div>
                            </article>
                            <article class="order-summary-item order-summary-cancelled">
                                <span class="order-summary-icon"><i class="bi bi-x-circle"></i></span>
                                <div><strong>{{ $orderCounts['cancelled'] ?? 0 }}</strong><span>Pesanan Dibatalkan</span></div>
                            </article>
                        </div>
                    </section>

                    <section class="profile-card order-list-card">
                        <div class="profile-card-header">
                            <div>
                                <p class="profile-card-label">Pembaruan</p>
                                <h2>Daftar Pesanan</h2>
                            </div>
                        </div>
                        @forelse ($orders as $order)
                            @php
                                $statusLabels = [
                                    'pending_approval' => 'Menunggu Persetujuan',
                                    'awaiting_payment' => 'Menunggu Pembayaran',
                                    'processing' => 'Sedang Diproses',
                                    'rejected' => 'Ditolak Mitra',
                                    'completed' => 'Selesai',
                                ];
                            @endphp
                            <article class="customer-order-card">
                                <div class="customer-order-header">
                                    <div>
                                        <span class="customer-order-number">Pesanan #{{ str_pad((string) $order->id, 6, '0', STR_PAD_LEFT) }}</span>
                                        <span class="customer-order-date">{{ $order->created_at->format('d M Y, H:i') }}</span>
                                    </div>
                                    <span class="order-status-badge order-status-{{ $order->status }}">{{ $statusLabels[$order->status] ?? $order->status }}</span>
                                </div>
                                <div class="customer-order-shop"><i class="bi bi-shop"></i> {{ $order->partner_name }}</div>
                                <div class="customer-order-lines">
                                    @foreach ($order->items as $item)
                                        <div class="customer-order-line">
                                            <div>
                                                <strong>{{ $item['service_label'] }}</strong>
                                                <p>{{ $item['detail'] }}</p>
                                            </div>
                                            <span>{{ $item['qty_label'] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="customer-order-address"><i class="bi bi-geo-alt"></i> {{ $order->customer_address }}</div>
                                @if ($order->additional_note)
                                    <p class="customer-order-note"><strong>Catatan:</strong> {{ $order->additional_note }}</p>
                                @endif
                                <div class="customer-order-total">
                                    <span>Total pesanan</span>
                                    <strong>Rp{{ number_format($order->total, 0, ',', '.') }}</strong>
                                </div>

                                @if ($order->status === 'pending_approval')
                                    <p class="customer-order-message"><i class="bi bi-hourglass-split"></i> Menunggu konfirmasi dari mitra. Pilihan pembayaran muncul setelah pesanan disetujui.</p>
                                @elseif ($order->status === 'awaiting_payment')
                                    <form method="POST" action="{{ route('orders.pay', $order) }}" class="customer-payment-form">
                                        @csrf
                                        <fieldset>
                                            <legend>Rincian Pembayaran</legend>
                                            <p>Pilih metode pembayaran. Setelah Anda menyelesaikan pembayaran secara manual, konfirmasikan di bawah ini.</p>
                                            <label><input type="radio" name="payment_method" value="qris" required> QRIS</label>
                                            <label><input type="radio" name="payment_method" value="transfer" required> Transfer Bank</label>
                                        </fieldset>
                                        <button type="submit" class="profile-save-btn">Konfirmasi Sudah Membayar</button>
                                        <small>Pembayaran saat ini dikonfirmasi secara manual dan belum terhubung ke payment gateway.</small>
                                    </form>
                                @elseif ($order->status === 'processing')
                                    <p class="customer-order-message"><i class="bi bi-arrow-repeat"></i> Pembayaran terkonfirmasi melalui {{ $order->payment_method === 'qris' ? 'QRIS' : 'Transfer Bank' }}. Mitra sedang memproses pesanan Anda.</p>
                                @elseif ($order->status === 'rejected')
                                    <p class="customer-order-message order-message-rejected"><i class="bi bi-x-circle"></i> Mitra belum dapat menerima pesanan ini.</p>
                                @elseif ($order->status === 'completed')
                                    <p class="customer-order-message order-message-completed"><i class="bi bi-check-circle"></i> Pesanan telah selesai.</p>
                                @endif
                                @if (in_array($order->status, ['awaiting_payment', 'processing', 'completed'], true))
                                    <a href="{{ route('orders.chat', $order) }}" class="customer-order-message">Chat dengan Mitra</a>
                                @endif
                            </article>
                        @empty
                            <div class="order-list-empty">
                                <span><i class="bi bi-receipt"></i></span>
                                <h2>Belum ada riwayat pesanan</h2>
                                <p>Pesanan yang Anda ajukan akan tampil di halaman ini.</p>
                                <a href="{{ route('cetak') }}" class="profile-save-btn">Mulai Pesan</a>
                            </div>
                        @endforelse
                    </section>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <div class="modal fade" id="profileEditModal" tabindex="-1" aria-labelledby="profileEditModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content profile-modal">
                <form method="POST" action="{{ route('profil.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="modal-header profile-modal-header">
                        <div>
                            <p class="profile-card-label">Perbarui Data</p>
                            <h2 class="modal-title" id="profileEditModalLabel">Edit Profil</h2>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body profile-modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="profile-form-label" for="editName">Nama Lengkap</label>
                                <input type="text" class="form-control profile-form-control" id="editName" name="name" value="{{ old('name', auth()->user()->name) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="profile-form-label" for="editUsername">Username</label>
                                <input type="text" class="form-control profile-form-control" id="editUsername" name="username" value="{{ old('username', auth()->user()->username) }}" required>
                            </div>
                            <div class="col-12">
                                <label class="profile-form-label" for="editEmail">Email</label>
                                <input type="email" class="form-control profile-form-control" id="editEmail" name="email" value="{{ old('email', auth()->user()->email) }}" required>
                            </div>
                            <div class="col-12">
                                <label class="profile-form-label" for="editPhone">Nomor HP</label>
                                <input type="text" class="form-control profile-form-control" id="editPhone" name="phone" value="{{ old('phone', auth()->user()->phone) }}" placeholder="Contoh: 081234567890">
                            </div>
                            <div class="col-12">
                                <label class="profile-form-label" for="editAddress">Alamat Lengkap</label>
                                <textarea class="form-control profile-form-control" id="editAddress" name="address" rows="3" placeholder="Masukkan alamat lengkap">{{ old('address', auth()->user()->address) }}</textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer profile-modal-footer">
                        <button type="button" class="profile-cancel-btn" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="profile-save-btn">
                            <i class="bi bi-check-lg"></i>
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/profil.js') }}"></script>
@endpush
