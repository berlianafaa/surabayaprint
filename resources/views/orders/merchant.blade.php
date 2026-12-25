@extends('layouts.partner')

@section('title', 'Pesanan Masuk - SurabayaPrint')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/orders.css') }}">
@endpush

@section('content')
    <section class="merchant-orders-page">
        <div class="container">
            <header class="merchant-orders-heading">
                <p>Panel Mitra</p>
                <h1>Pesanan Masuk</h1>
                <span>Periksa pengajuan pelanggan, setujui pesanan, dan perbarui status pengerjaan.</span>
            </header>

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <div class="merchant-orders-list">
                @forelse ($orders as $order)
                    @php
                        $statusLabels = [
                            'pending_approval' => 'Menunggu Persetujuan',
                            'awaiting_payment' => 'Menunggu Pembayaran Pelanggan',
                            'processing' => 'Sedang Diproses',
                            'rejected' => 'Ditolak',
                            'completed' => 'Selesai',
                        ];
                    @endphp
                    <article class="merchant-order-card">
                        <div class="merchant-order-header">
                            <div>
                                <span class="merchant-order-number">Pesanan #{{ str_pad((string) $order->id, 6, '0', STR_PAD_LEFT) }}</span>
                                <span class="merchant-order-date">{{ $order->created_at->format('d M Y, H:i') }}</span>
                            </div>
                            <span class="order-status-badge order-status-{{ $order->status }}">{{ $statusLabels[$order->status] ?? $order->status }}</span>
                        </div>

                        <div class="merchant-order-customer">
                            <div><span>Pelanggan</span><strong>{{ $order->customer_name }}</strong></div>
                            <div><span>Alamat</span><strong>{{ $order->customer_address }}</strong></div>
                            @if ($order->delivery_person_name)
                                <div><span>Pengantar</span><strong>{{ $order->delivery_person_name }} · {{ $order->delivery_person_phone }}</strong></div>
                            @endif
                        </div>

                        <div class="merchant-order-lines">
                            @foreach ($order->items as $item)
                                <div class="merchant-order-line">
                                    <div>
                                        <strong>{{ $item['service_label'] }}</strong>
                                        <p>{{ $item['detail'] }}</p>
                                    </div>
                                    <span>{{ $item['qty_label'] }}</span>
                                </div>
                            @endforeach
                        </div>

                        @if ($order->additional_note)
                            <p class="merchant-order-note"><strong>Catatan pelanggan:</strong> {{ $order->additional_note }}</p>
                        @endif

                        <div class="merchant-order-total">
                            <span>Total pesanan</span>
                            <strong>Rp{{ number_format($order->total, 0, ',', '.') }}</strong>
                        </div>

                        @if ($order->status === 'pending_approval')
                            <div class="merchant-order-actions">
                                <form method="POST" action="{{ route('orders.approve', $order) }}">
                                    @csrf
                                    <button type="submit" class="merchant-approve-btn">Setujui Pesanan</button>
                                </form>
                                <form method="POST" action="{{ route('orders.reject', $order) }}">
                                    @csrf
                                    <button type="submit" class="merchant-reject-btn">Tolak</button>
                                </form>
                            </div>
                        @elseif ($order->status === 'awaiting_payment')
                            <p class="merchant-order-message">Menunggu pelanggan menyelesaikan pembayaran.</p>
                        @elseif ($order->status === 'processing')
                            <div class="merchant-order-actions">
                                <p class="merchant-order-message">Pembayaran {{ $order->payment_method === 'qris' ? 'QRIS' : 'Transfer Bank' }} sudah dikonfirmasi pelanggan.</p>
                                <form method="POST" action="{{ route('orders.complete', $order) }}">
                                    @csrf
                                    <button type="submit" class="merchant-approve-btn">Tandai Selesai</button>
                                </form>
                            </div>
                        @endif
                        @if (in_array($order->status, ['awaiting_payment', 'processing', 'completed'], true))
                            <a href="{{ route('orders.chat', $order) }}" class="merchant-order-message">Chat dengan Pelanggan</a>
                        @endif
                    </article>
                @empty
                    <div class="merchant-orders-empty">
                        <i class="bi bi-inbox"></i>
                        <h2>Belum ada pesanan masuk</h2>
                        <p>Pengajuan pesanan untuk toko Anda akan muncul di halaman ini.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>
@endsection
