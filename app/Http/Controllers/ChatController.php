<?php

namespace App\Http\Controllers;

use App\Models\ChatRoom;
use App\Models\Order;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function index(Request $request): View
    {
        $rooms = $this->conversations($request);

        return view('chat', [
            'conversations' => $rooms,
            'activeRoom' => null,
            'roomOrders' => collect(),
            'selectedOrder' => null,
            'layout' => $request->user()->role === 'mitra' ? 'layouts.partner' : 'layouts.app',
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $this->authorizeConversation($request, $order);

        $room = $this->roomForOrder($order);

        return view('chat', [
            'conversations' => $this->conversations($request),
            'activeRoom' => $room->load(['customer', 'partnerProfile']),
            'roomOrders' => $this->ordersForRoom($room),
            'selectedOrder' => $order,
            'layout' => $request->user()->role === 'mitra' ? 'layouts.partner' : 'layouts.app',
        ]);
    }

    public function showRoom(Request $request, ChatRoom $chatRoom): View
    {
        $this->authorizeRoom($request, $chatRoom);
        $roomOrders = $this->ordersForRoom($chatRoom);
        $selectedOrder = null;

        if ($request->filled('order')) {
            $selectedOrder = $roomOrders->firstWhere('id', (int) $request->integer('order'));
            abort_unless($selectedOrder !== null, 404);
        }

        return view('chat', [
            'conversations' => $this->conversations($request),
            'activeRoom' => $chatRoom->load(['customer', 'partnerProfile']),
            'roomOrders' => $roomOrders,
            'selectedOrder' => $selectedOrder,
            'layout' => $request->user()->role === 'mitra' ? 'layouts.partner' : 'layouts.app',
        ]);
    }

    public function store(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeConversation($request, $order);
        $room = $this->roomForOrder($order);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        ChatRoom::query()->whereKey($room->id)->firstOrFail();
        $room->messages()->create([
            'order_id' => $order->id,
            'sender_id' => $request->user()->id,
            'message' => trim($validated['message']),
        ]);

        return redirect()->route('chat.room', $room)->with('success', 'Pesan berhasil dikirim.');
    }

    public function storeRoom(Request $request, ChatRoom $chatRoom): RedirectResponse
    {
        $this->authorizeRoom($request, $chatRoom);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'order_id' => ['nullable', 'integer'],
        ]);

        $orderId = null;
        if ($validated['order_id'] ?? null) {
            $order = $this->ordersForRoom($chatRoom)->firstWhere('id', (int) $validated['order_id']);
            abort_unless($order !== null, 404);
            $orderId = $order->id;
        }

        $chatRoom->messages()->create([
            'order_id' => $orderId,
            'sender_id' => $request->user()->id,
            'message' => trim($validated['message']),
        ]);

        return redirect()->route('chat.room', $chatRoom)->with('success', 'Pesan berhasil dikirim.');
    }

    private function conversations(Request $request): Collection
    {
        $user = $request->user();

        if ($user->role === 'pelanggan') {
            $rooms = ChatRoom::query()
                ->where('customer_id', $user->id)
                ->with(['partnerProfile', 'messages.sender'])
                ->latest()
                ->get();

            return $this->attachLatestOrders($rooms);
        }

        abort_unless($user->role === 'mitra', 403);

        $rooms = ChatRoom::query()
            ->where('partner_profile_id', $user->partnerProfile?->id)
            ->with(['customer', 'partnerProfile', 'messages.sender'])
            ->latest()
            ->get();

        return $this->attachLatestOrders($rooms);
    }

    private function attachLatestOrders(Collection $rooms): Collection
    {
        foreach ($rooms as $room) {
            $room->setRelation('latestOrder', Order::query()
                ->where('user_id', $room->customer_id)
                ->where('partner_profile_id', $room->partner_profile_id)
                ->latest()
                ->first());
        }

        return $rooms;
    }

    private function roomForOrder(Order $order): ChatRoom
    {
        return ChatRoom::query()->firstOrCreate([
            'customer_id' => $order->user_id,
            'partner_profile_id' => $order->partner_profile_id,
        ]);
    }

    private function ordersForRoom(ChatRoom $room): Collection
    {
        return Order::query()
            ->where('user_id', $room->customer_id)
            ->where('partner_profile_id', $room->partner_profile_id)
            ->latest()
            ->get();
    }

    private function authorizeRoom(Request $request, ChatRoom $chatRoom): void
    {
        $user = $request->user();
        $isCustomer = $user->role === 'pelanggan' && $chatRoom->customer_id === $user->id;
        $isMerchant = $user->role === 'mitra'
            && $chatRoom->partner_profile_id === $user->partnerProfile?->id;

        abort_unless($isCustomer || $isMerchant, 404);
    }

    private function authorizeConversation(Request $request, Order $order): void
    {
        abort_unless(in_array($order->status, ['awaiting_payment', 'processing', 'completed'], true), 404);

        $user = $request->user();
        $isCustomer = $user->role === 'pelanggan' && $order->user_id === $user->id;
        $isMerchant = $user->role === 'mitra'
            && $user->partnerProfile?->id === $order->partner_profile_id;

        abort_unless($isCustomer || $isMerchant, 404);
    }
}
