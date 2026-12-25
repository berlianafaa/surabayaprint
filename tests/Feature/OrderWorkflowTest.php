<?php

namespace Tests\Feature;

use App\Models\ChatMessage;
use App\Models\ChatRoom;
use App\Models\Order;
use App\Models\PartnerProfile;
use App\Models\User;
use App\Notifications\OrderStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_ready_partner_is_listed_for_customers_and_unavailable_partners_are_hidden(): void
    {
        $this->createMerchant('Mitra Baru Siap');
        $this->createMerchant('Mitra Menunggu', 'pending');
        $incompleteMerchant = $this->createMerchant('Mitra Belum Siap');
        $incompleteMerchant->partnerProfile->update(['setup_completed_at' => null]);
        $customer = User::factory()->create(['role' => 'pelanggan']);

        $homeResponse = $this->get(route('welcome'));
        $orderResponse = $this->actingAs($customer)->get(route('cetak'));

        $homeResponse->assertOk()
            ->assertSee('Mitra Baru Siap')
            ->assertViewHas('partners', fn ($partners): bool => collect($partners)->pluck('name')->all() === ['Mitra Baru Siap']);
        $orderResponse->assertOk()
            ->assertViewHas('partners', fn ($partners): bool => collect($partners)->pluck('name')->all() === ['Mitra Baru Siap']);
    }

    public function test_customer_submission_creates_a_pending_order_with_server_calculated_total(): void
    {
        $merchant = $this->createMerchant('Percetakan Dynamic');
        $merchant->partnerProfile->update(['product_prices' => ['map' => 7300]]);
        $customer = User::factory()->create([
            'role' => 'pelanggan',
            'username' => 'pelanggan',
            'address' => 'Jl. Contoh No. 1',
        ]);

        $payload = $this->validOrderPayload($merchant->partnerProfile->id);
        $payload['total'] = 1;
        $response = $this->actingAs($customer)->postJson(route('orders.store'), $payload);

        $response->assertCreated()
            ->assertJsonPath('orders.0.status', 'pending_approval')
            ->assertJsonPath('orders.0.total', 14600);
        $this->assertDatabaseHas('orders', [
            'user_id' => $customer->id,
            'partner_profile_id' => $merchant->partnerProfile->id,
            'partner_slug' => 'partner-'.$merchant->partnerProfile->id,
            'status' => 'pending_approval',
            'payment_status' => 'unpaid',
            'total' => 14600,
        ]);
    }

    public function test_customer_can_submit_multiple_pickup_orders_with_zero_distance(): void
    {
        $merchant = $this->createMerchant('Percetakan Ambil');
        $customer = User::factory()->create(['role' => 'pelanggan']);
        $payload = $this->validOrderPayload($merchant->partnerProfile->id);
        $payload['items'][] = $payload['items'][0];
        $payload['items'][0]['distance_km'] = 0;
        $payload['items'][1]['distance_km'] = 0;

        $response = $this->actingAs($customer)->postJson(route('orders.store'), $payload);

        $response->assertCreated();
        $this->assertDatabaseCount('orders', 1);
        $order = Order::where('user_id', $customer->id)->firstOrFail();
        $this->assertSame('ambil', $order->items[0]['pickup']);
        $this->assertNull($order->items[0]['distance_km']);
        $this->assertSame('ambil', $order->items[1]['pickup']);
        $this->assertNull($order->items[1]['distance_km']);
    }

    public function test_banner_order_total_uses_square_meter_price_and_quantity(): void
    {
        $merchant = $this->createMerchant('Happy Print');
        $merchant->partnerProfile->update([
            'service_prices' => ['cetak-banner' => 6000],
        ]);
        $customer = User::factory()->create(['role' => 'pelanggan']);
        $payload = $this->validOrderPayload($merchant->partnerProfile->id, [
            'service_code' => 'cetak-banner',
            'specification' => [
                'quantity' => 2,
                'length' => 200,
                'width' => 100,
            ],
        ]);

        $response = $this->actingAs($customer)->postJson(route('orders.store'), $payload);

        $response->assertCreated()
            ->assertJsonPath('orders.0.total', 24000);
        $this->assertDatabaseHas('orders', [
            'user_id' => $customer->id,
            'partner_profile_id' => $merchant->partnerProfile->id,
            'subtotal' => 24000,
            'total' => 24000,
        ]);
    }

    public function test_delivery_uses_partner_rate_and_snapshots_the_default_courier_once_per_order(): void
    {
        $customer = User::factory()->create(['role' => 'pelanggan']);
        $merchant = $this->createMerchant('Percetakan Antar');
        $payload = $this->validOrderPayload($merchant->partnerProfile->id, [
            'pickup' => 'antar',
            'distance_km' => 2.5,
            'specification' => [
                'quantity' => 4,
                'products' => [['id' => 'map', 'quantity' => 4]],
            ],
        ]);
        $payload['items'][] = $payload['items'][0];

        $response = $this->actingAs($customer)->postJson(
            route('orders.store'),
            $payload,
        );

        $orderId = $response->assertCreated()->json('orders.0.id');
        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'partner_profile_id' => $merchant->partnerProfile->id,
            'subtotal' => 40000,
            'delivery_fee' => 4500,
            'total' => 44500,
            'delivery_person_name' => 'Kurir Percetakan Antar',
            'delivery_person_phone' => '08123456789',
        ]);
    }

    public function test_merchant_approval_enables_customer_payment_and_starts_processing(): void
    {
        $customer = User::factory()->create([
            'role' => 'pelanggan',
            'username' => 'pelanggan',
        ]);
        $merchant = $this->createMerchant('Cahaya Print Surabaya');
        $createResponse = $this->actingAs($customer)->postJson(
            route('orders.store'),
            $this->validOrderPayload($merchant->partnerProfile->id),
        );
        $orderId = $createResponse->assertCreated()->json('orders.0.id');

        $this->actingAs($merchant)
            ->post(route('orders.approve', $orderId))
            ->assertRedirect(route('mitra.orders.index'));
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'awaiting_payment']);

        $this->actingAs($customer)
            ->post(route('orders.pay', $orderId), ['payment_method' => 'qris'])
            ->assertRedirect(route('riwayat-pesanan'));
        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'status' => 'processing',
            'payment_status' => 'paid',
            'payment_method' => 'qris',
        ]);
    }

    public function test_merchant_approval_and_completion_send_customer_notifications(): void
    {
        Notification::fake();
        $customer = User::factory()->create(['role' => 'pelanggan']);
        $merchant = $this->createMerchant('Notifikasi Print');
        $createResponse = $this->actingAs($customer)->postJson(
            route('orders.store'),
            $this->validOrderPayload($merchant->partnerProfile->id, [
                'pickup' => 'antar',
                'distance_km' => 2,
                'specification' => [
                    'quantity' => 4,
                    'products' => [
                        ['id' => 'map', 'quantity' => 4],
                    ],
                ],
            ]),
        );
        $orderId = $createResponse->assertCreated()->json('orders.0.id');

        $this->actingAs($merchant)
            ->post(route('orders.approve', $orderId))
            ->assertRedirect(route('mitra.orders.index'));
        Notification::assertSentTo(
            $customer,
            OrderStatusNotification::class,
            fn (OrderStatusNotification $notification): bool => $notification->message === 'Pesanan Anda sedang diproses, mohon untuk menunggu.'
                && $notification->orderId === $orderId,
        );

        $this->actingAs($customer)
            ->post(route('orders.pay', $orderId), ['payment_method' => 'qris']);
        $this->actingAs($merchant)
            ->post(route('orders.complete', $orderId))
            ->assertRedirect(route('mitra.orders.index'));
        Notification::assertSentTo(
            $customer,
            OrderStatusNotification::class,
            fn (OrderStatusNotification $notification): bool => $notification->message === 'Pesanan sudah jadi dan akan diantar ke alamat Anda.'
                && $notification->orderId === $orderId,
        );
    }

    public function test_one_chat_room_keeps_history_for_all_orders_with_the_same_partner(): void
    {
        $customer = User::factory()->create(['role' => 'pelanggan']);
        $merchant = $this->createMerchant('Chat Berulang');
        $firstResponse = $this->actingAs($customer)->postJson(
            route('orders.store'),
            $this->validOrderPayload($merchant->partnerProfile->id),
        );
        $firstOrderId = $firstResponse->assertCreated()->json('orders.0.id');
        $secondResponse = $this->actingAs($customer)->postJson(
            route('orders.store'),
            $this->validOrderPayload($merchant->partnerProfile->id),
        );
        $secondOrderId = $secondResponse->assertCreated()->json('orders.0.id');

        $this->actingAs($merchant)->post(route('orders.approve', $firstOrderId));
        $this->actingAs($merchant)->post(route('orders.approve', $secondOrderId));

        $room = ChatRoom::query()
            ->where('customer_id', $customer->id)
            ->where('partner_profile_id', $merchant->partnerProfile->id)
            ->firstOrFail();

        $this->actingAs($customer)
            ->post(route('chat.room.store', $room), [
                'order_id' => $secondOrderId,
                'message' => 'Pesanan kedua sudah bisa diproses?',
            ])
            ->assertRedirect(route('chat.room', $room));

        $this->actingAs($merchant)
            ->get(route('chat.room', $room))
            ->assertOk()
            ->assertSee('Pesanan #'.str_pad((string) $firstOrderId, 6, '0', STR_PAD_LEFT))
            ->assertSee('Pesanan #'.str_pad((string) $secondOrderId, 6, '0', STR_PAD_LEFT))
            ->assertSee('Pesanan kedua sudah bisa diproses?');

        $this->assertSame(1, ChatRoom::query()
            ->where('customer_id', $customer->id)
            ->where('partner_profile_id', $merchant->partnerProfile->id)
            ->count());
        $this->assertDatabaseHas('chat_messages', [
            'chat_room_id' => $room->id,
            'order_id' => $secondOrderId,
            'sender_id' => $customer->id,
            'message' => 'Pesanan kedua sudah bisa diproses?',
        ]);
    }

    public function test_customer_can_open_each_old_order_context_inside_the_same_partner_room(): void
    {
        $customer = User::factory()->create(['role' => 'pelanggan']);
        $merchant = $this->createMerchant('Riwayat Chat Mitra');
        $firstResponse = $this->actingAs($customer)->postJson(
            route('orders.store'),
            $this->validOrderPayload($merchant->partnerProfile->id),
        );
        $firstOrderId = $firstResponse->assertCreated()->json('orders.0.id');
        $secondResponse = $this->actingAs($customer)->postJson(
            route('orders.store'),
            $this->validOrderPayload($merchant->partnerProfile->id),
        );
        $secondOrderId = $secondResponse->assertCreated()->json('orders.0.id');

        $this->actingAs($merchant)->post(route('orders.approve', $firstOrderId));
        $this->actingAs($merchant)->post(route('orders.approve', $secondOrderId));

        $room = ChatRoom::query()
            ->where('customer_id', $customer->id)
            ->where('partner_profile_id', $merchant->partnerProfile->id)
            ->firstOrFail();

        $this->actingAs($customer)
            ->get(route('chat.room', ['chatRoom' => $room, 'order' => $firstOrderId]))
            ->assertOk()
            ->assertSee('Pesanan #'.str_pad((string) $firstOrderId, 6, '0', STR_PAD_LEFT))
            ->assertViewHas('selectedOrder', fn (Order $order): bool => $order->id === $firstOrderId);

        $this->actingAs($customer)
            ->get(route('chat.room', ['chatRoom' => $room, 'order' => $secondOrderId]))
            ->assertOk()
            ->assertViewHas('selectedOrder', fn (Order $order): bool => $order->id === $secondOrderId);
    }

    public function test_approved_partner_can_open_the_customer_chat_page(): void
    {
        $customer = User::factory()->create(['role' => 'pelanggan']);
        $merchant = $this->createMerchant('Chat Mitra');
        $createResponse = $this->actingAs($customer)->postJson(
            route('orders.store'),
            $this->validOrderPayload($merchant->partnerProfile->id),
        );
        $orderId = $createResponse->assertCreated()->json('orders.0.id');

        $this->actingAs($merchant)
            ->post(route('orders.approve', $orderId));

        $this->actingAs($merchant)
            ->get(route('partner.chat'))
            ->assertOk()
            ->assertSee('Chat Pelanggan')
            ->assertSee('Pesanan #'.str_pad((string) $orderId, 6, '0', STR_PAD_LEFT));
    }

    public function test_accepted_order_participants_can_chat_and_other_merchants_are_denied(): void
    {
        $customer = User::factory()->create(['role' => 'pelanggan']);
        $merchant = $this->createMerchant('Chat Print');
        $otherMerchant = $this->createMerchant('Toko Lain');
        $createResponse = $this->actingAs($customer)->postJson(
            route('orders.store'),
            $this->validOrderPayload($merchant->partnerProfile->id),
        );
        $orderId = $createResponse->assertCreated()->json('orders.0.id');

        $this->actingAs($merchant)->post(route('orders.approve', $orderId));
        $room = ChatRoom::query()
            ->where('customer_id', $customer->id)
            ->where('partner_profile_id', $merchant->partnerProfile->id)
            ->firstOrFail();
        $this->actingAs($customer)
            ->post(route('chat.store', $orderId), ['message' => 'Mohon diinformasikan progresnya'])
            ->assertRedirect(route('chat.room', $room));
        $this->actingAs($merchant)
            ->post(route('chat.store', $orderId), ['message' => 'Pesanan sedang diproses'])
            ->assertRedirect(route('chat.room', $room));
        $this->actingAs($otherMerchant)
            ->get(route('orders.chat', $orderId))
            ->assertNotFound();

        $this->assertDatabaseHas('chat_messages', [
            'order_id' => $orderId,
            'sender_id' => $customer->id,
            'message' => 'Mohon diinformasikan progresnya',
        ]);
        $this->assertDatabaseHas('chat_messages', [
            'order_id' => $orderId,
            'sender_id' => $merchant->id,
            'message' => 'Pesanan sedang diproses',
        ]);
        $this->assertSame(2, ChatMessage::query()->where('order_id', $orderId)->count());
    }

    public function test_merchant_cannot_approve_another_shop_order(): void
    {
        $customer = User::factory()->create(['role' => 'pelanggan']);
        $otherMerchant = $this->createMerchant('Sinar Abadi Printing');
        $orderPartner = $this->createMerchant('Toko Tujuan');
        $order = Order::query()->create([
            'user_id' => $customer->id,
            'partner_profile_id' => $orderPartner->partnerProfile->id,
            'partner_slug' => 'partner-'.$orderPartner->partnerProfile->id,
            'partner_name' => 'Toko Tujuan',
            'customer_name' => 'Pelanggan',
            'customer_address' => 'Alamat Pelanggan',
            'items' => [],
            'subtotal' => 10000,
            'delivery_fee' => 0,
            'total' => 10000,
            'status' => 'pending_approval',
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($otherMerchant)
            ->post(route('orders.approve', $order))
            ->assertNotFound();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'pending_approval']);
    }

    public function test_pending_merchant_cannot_manage_orders_before_admin_approval(): void
    {
        $pendingMerchant = $this->createMerchant('Mitra Menunggu', 'pending');

        $this->actingAs($pendingMerchant)
            ->get(route('mitra.orders.index'))
            ->assertForbidden();
    }

    public function test_unapproved_partner_cannot_receive_customer_order_submissions(): void
    {
        $customer = User::factory()->create(['role' => 'pelanggan']);
        $pendingMerchant = $this->createMerchant('Mitra Belum Disetujui', 'pending');

        $this->actingAs($customer)
            ->postJson(route('orders.store'), $this->validOrderPayload($pendingMerchant->partnerProfile->id))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_partner_cannot_receive_a_service_that_is_not_in_its_catalog(): void
    {
        $customer = User::factory()->create(['role' => 'pelanggan']);
        $merchant = $this->createMerchant('Mitra Layanan Terbatas');
        $merchant->partnerProfile->update(['available_services' => ['print']]);

        $this->actingAs($customer)
            ->postJson(route('orders.store'), $this->validOrderPayload($merchant->partnerProfile->id))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_pending_merchant_sees_approval_status_on_partner_dashboard(): void
    {
        $pendingMerchant = $this->createMerchant('Mitra Menunggu', 'pending');

        $this->actingAs($pendingMerchant)
            ->get(route('partner.dashboard'))
            ->assertOk()
            ->assertSee('Pengaturan dapat disimpan sekarang')
            ->assertSee('setelah disetujui administrator');
    }

    public function test_unauthenticated_customer_cannot_submit_an_order(): void
    {
        $merchant = $this->createMerchant('Percetakan Guest');

        $this->postJson(route('orders.store'), $this->validOrderPayload($merchant->partnerProfile->id))
            ->assertUnauthorized();

        $this->assertDatabaseCount('orders', 0);
    }

    private function validOrderPayload(int $partnerId, array $itemOverrides = []): array
    {
        return [
            'customer_name' => 'Pelanggan Contoh',
            'customer_address' => 'Jl. Contoh No. 1',
            'additional_note' => 'Cetak dengan rapi',
            'items' => [
                array_merge([
                    'partner_id' => $partnerId,
                    'service_code' => 'perlengkapan-lainnya',
                    'specification' => [
                        'quantity' => 2,
                        'products' => [
                            ['id' => 'map', 'quantity' => 2],
                        ],
                    ],
                    'file_name' => null,
                    'pickup' => 'ambil',
                    'distance_km' => null,
                ], $itemOverrides),
            ],
        ];
    }

    private function createMerchant(string $businessName, string $approvalStatus = 'approved'): User
    {
        $merchant = User::factory()->create([
            'role' => 'mitra',
            'username' => strtolower(str_replace(' ', '', $businessName)),
        ]);

        PartnerProfile::query()->create([
            'user_id' => $merchant->id,
            'business_name' => $businessName,
            'owner_name' => $merchant->name,
            'phone' => '08123456789',
            'business_address' => 'Jl. Mitra No. 1',
            'district' => 'Surabaya',
            'operating_hours' => '08.00 - 17.00',
            'approval_status' => $approvalStatus,
            'latitude' => -7.2575,
            'longitude' => 112.7521,
            'available_services' => [
                'print',
                'cetak-banner',
                'cetak-sertifikat',
                'id-card',
                'stiker',
                'perlengkapan-lainnya',
            ],
            'service_prices' => [
                'print' => 1000,
                'cetak-banner' => 15000,
                'cetak-sertifikat' => 5000,
                'id-card' => 5000,
                'stiker' => 5000,
            ],
            'product_prices' => ['map' => 5000],
            'shipping_rate_per_km' => 1800,
            'courier_name' => 'Kurir '.$businessName,
            'courier_phone' => '08123456789',
            'setup_completed_at' => now(),
        ]);

        return $merchant;
    }
}
