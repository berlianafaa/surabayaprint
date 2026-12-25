@extends($layout ?? 'layouts.app')

@section('title', 'Chat - SurabayaPrint')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/chat.css') }}">
@endpush

@section('content')
    <section class="chat-page">
        <div class="container">
            <header class="chat-heading">
                <p>{{ auth()->user()->role === 'mitra' ? 'Layanan Pelanggan Mitra' : 'Komunikasi Pesanan' }}</p>
                <h1>Chat Pesanan</h1>
                <span>{{ auth()->user()->role === 'mitra'
                    ? 'Pilih pesanan untuk menjawab pertanyaan pelanggan.'
                    : 'Berkomunikasi dengan mitra setelah pesanan diterima.' }}</span>
            </header>

            @if (session('success'))
                <div class="alert alert-success chat-alert">{{ session('success') }}</div>
            @endif

            <div class="chat-layout">
                <aside class="chat-list" aria-label="Daftar percakapan">
                    <div class="chat-list-heading">
                        <i class="bi bi-chat-dots-fill"></i>
                        <strong>Chat Mitra</strong>
                    </div>

                    @forelse ($conversations as $conversation)
                        @php
                            $conversationTitle = auth()->user()->role === 'mitra'
                                ? ($conversation->customer->name ?: $conversation->customer->username ?: 'Pelanggan')
                                : ($conversation->partnerProfile->business_name ?: 'Mitra');
                        @endphp
                        <a href="{{ route('chat.room', $conversation) }}"
                            class="chat-conversation {{ $activeRoom && $activeRoom->id === $conversation->id ? 'active' : '' }}">
                            <span class="chat-avatar">{{ strtoupper(mb_substr($conversationTitle, 0, 1)) }}</span>
                            <span class="chat-conversation-copy">
                                <strong>{{ $conversationTitle }}</strong>
                                <span>{{ $conversation->latestOrder
                                    ? 'Pesanan #'.str_pad((string) $conversation->latestOrder->id, 6, '0', STR_PAD_LEFT)
                                    : 'Chat mitra' }}</span>
                            </span>
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    @empty
                        <div class="chat-empty-list">
                            <i class="bi bi-chat-square-dots"></i>
                            <p>Belum ada pesanan yang dapat diobrolkan.</p>
                        </div>
                    @endforelse
                </aside>

                <section class="chat-thread" aria-label="Percakapan pesanan">
                    @if ($activeRoom)
                        @php
                            $threadTitle = auth()->user()->role === 'mitra'
                                ? ($activeRoom->customer->name ?: $activeRoom->customer->username ?: 'Pelanggan')
                                : ($activeRoom->partnerProfile->business_name ?: 'Mitra');
                            $latestOrder = $roomOrders->first();
                            $selectedOrder = $selectedOrder ?? $latestOrder;
                        @endphp
                        <header class="chat-thread-header">
                            <span class="chat-avatar">{{ strtoupper(mb_substr($threadTitle, 0, 1)) }}</span>
                            <div>
                                <strong>{{ $threadTitle }}</strong>
                                <span>{{ $selectedOrder
                                    ? 'Pesanan #'.str_pad((string) $selectedOrder->id, 6, '0', STR_PAD_LEFT)
                                    : 'Room chat mitra' }}</span>
                            </div>
                        </header>

                        <div class="chat-messages">
                            @if ($roomOrders->isNotEmpty())
                                <div class="chat-order-history">
                                    @foreach ($roomOrders as $roomOrder)
                                        <a href="{{ route('chat.room', ['chatRoom' => $activeRoom, 'order' => $roomOrder->id]) }}"
                                            class="{{ $selectedOrder && $roomOrder->id === $selectedOrder->id ? 'active' : '' }}">
                                            Pesanan #{{ str_pad((string) $roomOrder->id, 6, '0', STR_PAD_LEFT) }}
                                            <small>{{ $roomOrder->status === 'completed' ? 'Selesai' : ($roomOrder->status === 'processing' ? 'Diproses' : 'Menunggu pembayaran') }}</small>
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                            @php
                                $messages = $activeRoom->messages()->with('sender')->latest('id')->get()->reverse();
                            @endphp
                            @forelse ($messages as $message)
                                <article class="chat-message {{ $message->sender_id === auth()->id() ? 'chat-message-own' : '' }}">
                                    @if ($message->order_id)
                                        <small class="chat-message-order">Pesanan #{{ str_pad((string) $message->order_id, 6, '0', STR_PAD_LEFT) }}</small>
                                    @endif
                                    <p>{{ $message->message }}</p>
                                    <time>{{ $message->created_at->format('d M Y, H:i') }}</time>
                                </article>
                            @empty
                                <div class="chat-empty-thread">
                                    <i class="bi bi-chat-heart"></i>
                                    <p>Belum ada pesan. Mulai percakapan untuk mengonfirmasi detail pesanan.</p>
                                </div>
                            @endforelse
                        </div>

                        <form method="POST" action="{{ route('chat.room.store', $activeRoom) }}" class="chat-compose">
                            @csrf
                            @if ($selectedOrder)
                                <input type="hidden" name="order_id" value="{{ $selectedOrder->id }}">
                            @endif
                            <label for="chat-message" class="visually-hidden">Pesan</label>
                            <textarea id="chat-message" name="message" maxlength="2000" rows="2" placeholder="Tulis pesan..." required>{{ old('message') }}</textarea>
                            <button type="submit" aria-label="Kirim pesan">
                                <i class="bi bi-send-fill"></i>
                            </button>
                            @error('message')
                                <div class="text-danger chat-error">{{ $message }}</div>
                            @enderror
                        </form>
                    @else
                        <div class="chat-empty-thread">
                            <span class="chat-empty-icon"><i class="bi bi-chat-square-text"></i></span>
                            <h2>Pilih percakapan</h2>
                            <p>Pilih pesanan di sebelah kiri untuk mulai berkomunikasi.</p>
                        </div>
                    @endif
                </section>
            </div>
        </div>
    </section>
@endsection
