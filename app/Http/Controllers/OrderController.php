<?php

namespace App\Http\Controllers;

use App\Models\ChatRoom;
use App\Models\Order;
use App\Models\PartnerProfile;
use App\Notifications\OrderStatusNotification;
use App\Services\OrderPricingService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()?->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($request->user()?->role === 'mitra') {
            return redirect()->route('partner.dashboard');
        }

        $partners = PartnerProfile::query()
            ->availableForOrders()
            ->orderBy('business_name')
            ->get()
            ->map(fn (PartnerProfile $partner): array => [
                'id' => $partner->id,
                'name' => $partner->business_name,
                'location' => $partner->district,
                'address' => $partner->business_address,
                'hours' => $partner->operating_hours,
                'lat' => $partner->latitude,
                'lng' => $partner->longitude,
                'services' => $partner->available_services ?? [],
                'prices' => $partner->service_prices ?? [],
                'products' => $partner->product_prices ?? [],
                'shipping_rate_per_km' => $partner->shipping_rate_per_km ?? 0,
            ])
            ->values();

        return view('cetak', compact('partners'));
    }

    public function store(Request $request, OrderPricingService $pricing): JsonResponse
    {
        abort_unless($request->user()->role === 'pelanggan', 403);

        if (is_array($request->input('items'))) {
            $items = $request->input('items');

            foreach ($items as &$item) {
                if (is_array($item) && ($item['pickup'] ?? null) === 'ambil') {
                    $item['distance_km'] = null;
                }
            }
            unset($item);

            $request->merge(['items' => $items]);
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_address' => ['required', 'string', 'max:1000'],
            'additional_note' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*' => ['required', 'array:partner_id,service_code,specification,file_name,pickup,distance_km'],
            'items.*.partner_id' => ['required', 'integer', 'exists:partner_profiles,id'],
            'items.*.service_code' => ['required', 'string', 'in:print,cetak-banner,cetak-sertifikat,id-card,stiker,perlengkapan-lainnya'],
            'items.*.specification' => ['required', 'array:quantity,products,size,paper,color,finishing,length,width'],
            'items.*.specification.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.specification.products' => ['sometimes', 'array', 'max:20'],
            'items.*.specification.products.*' => ['required', 'array:id,quantity'],
            'items.*.specification.products.*.id' => ['required', 'string', 'in:map,solasi,pulpen,staples,amplop,kertas-hvs'],
            'items.*.specification.products.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.specification.size' => ['sometimes', 'string', 'max:10'],
            'items.*.specification.paper' => ['sometimes', 'string', 'max:30'],
            'items.*.specification.color' => ['sometimes', 'string', 'in:berwarna,hitam_putih'],
            'items.*.specification.finishing' => ['sometimes', 'string', 'in:print_saja,jilid'],
            'items.*.specification.length' => ['sometimes', 'integer', 'min:1', 'max:5000'],
            'items.*.specification.width' => ['sometimes', 'integer', 'min:1', 'max:5000'],
            'items.*.file_name' => ['nullable', 'string', 'max:255'],
            'items.*.pickup' => ['required', 'string', 'in:ambil,antar'],
            'items.*.distance_km' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
        ]);

        $partnerProfiles = PartnerProfile::query()
            ->whereIn('id', collect($validated['items'])->pluck('partner_id')->unique())
            ->availableForOrders()
            ->get()
            ->keyBy('id');

        $quotes = collect($validated['items'])->map(function (array $item) use ($partnerProfiles, $pricing): array {
            $partner = $partnerProfiles->get((int) $item['partner_id']);
            if ($partner === null) {
                throw ValidationException::withMessages(['items' => 'Mitra belum tersedia untuk menerima pesanan.']);
            }

            return $pricing->quote($item, $partner);
        });

        $orders = DB::transaction(function () use ($quotes, $validated, $request): Collection {
            $orders = new Collection;

            foreach ($quotes->groupBy(fn (array $item): string => $item['partner_profile_id'].':'.$item['pickup']) as $partnerItems) {
                $firstItem = $partnerItems->first();
                $partnerProfileId = $firstItem['partner_profile_id'];
                $deliveryItem = $partnerItems->first(fn (array $item): bool => $item['delivery_person_name'] !== null);
                $subtotal = (int) $partnerItems->sum('subtotal');
                $deliveryFee = (int) ($deliveryItem['delivery_fee'] ?? 0);

                $orders->push($request->user()->orders()->create([
                    'partner_profile_id' => $partnerProfileId,
                    'partner_slug' => $firstItem['partner_slug'],
                    'partner_name' => $firstItem['partner_name'],
                    'customer_name' => $validated['customer_name'],
                    'customer_address' => $validated['customer_address'],
                    'items' => $partnerItems->values()->all(),
                    'additional_note' => $validated['additional_note'] ?? null,
                    'subtotal' => $subtotal,
                    'delivery_fee' => $deliveryFee,
                    'delivery_person_name' => $deliveryItem['delivery_person_name'] ?? null,
                    'delivery_person_phone' => $deliveryItem['delivery_person_phone'] ?? null,
                    'total' => $subtotal + $deliveryFee,
                    'status' => 'pending_approval',
                    'payment_status' => 'unpaid',
                ]));
            }

            return $orders;
        });

        return response()->json([
            'message' => 'Pengajuan pesanan berhasil dikirim ke mitra.',
            'orders' => $orders->map(fn (Order $order): array => [
                'id' => $order->id,
                'partner_name' => $order->partner_name,
                'total' => $order->total,
                'status' => $order->status,
            ])->values(),
        ], 201);
    }

    public function history(Request $request): View
    {
        abort_unless($request->user()->role === 'pelanggan', 403);

        $orders = $request->user()->orders()->latest()->get();
        $counts = $orders->countBy('status');

        return view('profil', [
            'activeSection' => 'history',
            'orders' => $orders,
            'orderCounts' => [
                'total' => $orders->count(),
                'completed' => $counts->get('completed', 0),
                'processing' => $counts->get('processing', 0),
                'cancelled' => $counts->get('rejected', 0),
            ],
        ]);
    }

    public function merchantIndex(Request $request): View
    {
        $partner = $this->partnerProfile($request);
        $orders = Order::query()
            ->where('partner_profile_id', $partner->id)
            ->latest()
            ->get();

        return view('orders.merchant', compact('orders'));
    }

    public function approve(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeMerchantOrder($request, $order);
        $this->changeStatus($order, 'pending_approval', [
            'status' => 'awaiting_payment',
            'approved_at' => now(),
        ]);
        ChatRoom::query()->firstOrCreate([
            'customer_id' => $order->user_id,
            'partner_profile_id' => $order->partner_profile_id,
        ]);
        $order->refresh()->user->notify(new OrderStatusNotification(
            'Pesanan Diterima Mitra',
            'Pesanan Anda sedang diproses, mohon untuk menunggu.',
            $order->id,
        ));

        return redirect()->route('mitra.orders.index')->with('success', 'Pesanan disetujui. Pelanggan dapat melanjutkan pembayaran.');
    }

    public function reject(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeMerchantOrder($request, $order);
        $this->changeStatus($order, 'pending_approval', ['status' => 'rejected']);

        return redirect()->route('mitra.orders.index')->with('success', 'Pengajuan pesanan ditolak.');
    }

    public function pay(Request $request, Order $order): RedirectResponse
    {
        abort_unless($request->user()->role === 'pelanggan' && $order->user_id === $request->user()->id, 404);

        $validated = $request->validate([
            'payment_method' => ['required', 'string', 'in:qris,transfer'],
        ]);

        $this->changeStatus($order, 'awaiting_payment', [
            'status' => 'processing',
            'payment_status' => 'paid',
            'payment_method' => $validated['payment_method'],
            'paid_at' => now(),
        ]);

        return redirect()->route('riwayat-pesanan')->with('success', 'Pembayaran ditandai selesai. Pesanan diteruskan ke mitra untuk diproses.');
    }

    public function complete(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeMerchantOrder($request, $order);
        $this->changeStatus($order, 'processing', [
            'status' => 'completed',
            'completed_at' => now(),
        ]);
        $pickup = collect($order->refresh()->items)->first()['pickup'] ?? 'ambil';
        $message = $pickup === 'antar'
            ? 'Pesanan sudah jadi dan akan diantar ke alamat Anda.'
            : 'Pesanan sudah jadi dan bisa diambil di tempat.';
        $order->user->notify(new OrderStatusNotification(
            'Pesanan Sudah Jadi',
            $message,
            $order->id,
        ));

        return redirect()->route('mitra.orders.index')->with('success', 'Pesanan ditandai selesai.');
    }

    private function partnerProfile(Request $request): PartnerProfile
    {
        abort_unless($request->user()->role === 'mitra', 403);

        $partnerProfile = $request->user()->partnerProfile;
        abort_unless(
            $partnerProfile?->approval_status === 'approved' && $partnerProfile->setup_completed_at !== null,
            403,
            'Akun mitra harus disetujui admin dan menyelesaikan pengaturan usaha.',
        );

        return $partnerProfile;
    }

    private function authorizeMerchantOrder(Request $request, Order $order): void
    {
        abort_unless($this->partnerProfile($request)->id === $order->partner_profile_id, 404);
    }

    private function changeStatus(Order $order, string $expectedStatus, array $attributes): void
    {
        DB::transaction(function () use ($order, $expectedStatus, $attributes): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            abort_unless($lockedOrder->status === $expectedStatus, 409, 'Status pesanan sudah berubah.');
            $lockedOrder->update($attributes);
        });
    }
}
