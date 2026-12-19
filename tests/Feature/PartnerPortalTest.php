<?php

namespace Tests\Feature;

use App\Models\PartnerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_partner_can_save_business_catalog_shipping_and_courier_settings(): void
    {
        $partner = $this->createPartner();

        $this->actingAs($partner)
            ->put(route('partner.dashboard.update'), $this->validSettings())
            ->assertRedirect(route('partner.dashboard'))
            ->assertSessionHas('success');

        $profile = $partner->partnerProfile->fresh();

        $this->assertSame(['print', 'perlengkapan-lainnya'], $profile->available_services);
        $this->assertSame(['print' => 1200, 'jilid' => 2500], $profile->service_prices);
        $this->assertSame(['map' => 5000, 'pulpen' => 3000], $profile->product_prices);
        $this->assertSame(1800, $profile->shipping_rate_per_km);
        $this->assertSame('Kurir Contoh', $profile->courier_name);
        $this->assertNotNull($profile->setup_completed_at);
        $this->assertSame('pending', $profile->approval_status);
    }

    public function test_selected_service_must_have_a_valid_unit_price_before_setup_is_completed(): void
    {
        $partner = $this->createPartner();
        $settings = $this->validSettings();
        $settings['services'] = ['cetak-banner'];
        $settings['service_prices'] = ['print' => null];

        $this->actingAs($partner)
            ->from(route('partner.dashboard'))
            ->put(route('partner.dashboard.update'), $settings)
            ->assertRedirect(route('partner.dashboard'))
            ->assertSessionHasErrors('service_prices.cetak-banner');

        $this->assertNull($partner->partnerProfile->fresh()->setup_completed_at);
    }

    public function test_customers_cannot_access_the_partner_dashboard(): void
    {
        $customer = User::factory()->create(['role' => 'pelanggan']);

        $this->actingAs($customer)
            ->get(route('partner.dashboard'))
            ->assertForbidden();
    }

    public function test_partner_is_separated_from_customer_pages_and_navigation(): void
    {
        $partner = $this->createPartner();

        $this->actingAs($partner)
            ->get(route('beranda'))
            ->assertForbidden();

        $this->get(route('profil'))->assertForbidden();
        $this->get(route('cetak'))->assertRedirect(route('partner.dashboard'));
        $this->postJson(route('orders.store'), [])->assertForbidden();

        $this->get(route('partner.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Mitra')
            ->assertSee('Pengaturan Usaha')
            ->assertDontSee('id="cartBtn"', false)
            ->assertDontSee('Kelola Pelanggan')
            ->assertDontSee('Dashboard Admin');
    }

    public function test_partner_home_redirects_to_the_partner_dashboard(): void
    {
        $partner = $this->createPartner();

        $this->actingAs($partner)
            ->get(route('welcome'))
            ->assertRedirect(route('partner.dashboard'));
    }

    public function test_partner_login_redirects_to_business_setup_dashboard(): void
    {
        $partner = $this->createPartner();

        $this->post(route('login.store'), [
            'login' => $partner->username,
            'password' => 'password',
        ])->assertRedirect(route('partner.dashboard'));
    }

    public function test_customer_order_page_uses_only_approved_configured_partners(): void
    {
        $customer = User::factory()->create(['role' => 'pelanggan']);
        $approvedPartner = $this->createPartner();
        $approvedProfile = $approvedPartner->partnerProfile;
        $approvedProfile->update([
            'approval_status' => 'approved',
            'latitude' => -7.2575,
            'longitude' => 112.7521,
            'available_services' => ['print'],
            'service_prices' => ['print' => 1000],
            'product_prices' => [],
            'shipping_rate_per_km' => 2000,
            'courier_name' => 'Kurir Contoh',
            'courier_phone' => '08123456789',
            'setup_completed_at' => now(),
        ]);
        $pendingPartner = $this->createPartner();
        $pendingPartner->partnerProfile->update(['business_name' => 'Mitra Menunggu']);

        $this->actingAs($customer)
            ->get(route('cetak'))
            ->assertOk()
            ->assertSee($approvedProfile->business_name)
            ->assertDontSee($pendingPartner->partnerProfile->business_name);
    }

    public function test_partner_orders_page_uses_partner_navigation_without_customer_actions(): void
    {
        $partner = $this->createPartner();
        $partner->partnerProfile->update([
            'approval_status' => 'approved',
            'setup_completed_at' => now(),
        ]);

        $this->actingAs($partner)
            ->get(route('mitra.orders.index'))
            ->assertOk()
            ->assertSee('Pesanan Masuk')
            ->assertSee('Dashboard Mitra')
            ->assertDontSee('id="cartBtn"', false)
            ->assertDontSee('Dashboard Admin')
            ->assertDontSee('Kelola Pelanggan');
    }

    private function validSettings(): array
    {
        return [
            'business_name' => 'Percetakan Contoh',
            'owner_name' => 'Pemilik Contoh',
            'phone' => '08123456789',
            'business_address' => 'Jl. Contoh No. 1',
            'district' => 'Tegalsari',
            'operating_hours' => '08.00 - 17.00',
            'latitude' => -7.2575,
            'longitude' => 112.7521,
            'services' => ['print', 'perlengkapan-lainnya'],
            'service_prices' => [
                'print' => 1200,
                'jilid' => 2500,
            ],
            'product_prices' => [
                'map' => 5000,
                'pulpen' => 3000,
            ],
            'shipping_rate_per_km' => 1800,
            'courier_name' => 'Kurir Contoh',
            'courier_phone' => '08123456789',
        ];
    }

    private function createPartner(): User
    {
        $partner = User::factory()->create([
            'role' => 'mitra',
            'username' => 'mitra'.fake()->unique()->numerify('####'),
        ]);

        PartnerProfile::query()->create([
            'user_id' => $partner->id,
            'business_name' => 'Percetakan Contoh',
            'owner_name' => $partner->name,
            'phone' => '08123456789',
            'business_address' => 'Jl. Contoh No. 1',
            'district' => 'Tegalsari',
            'operating_hours' => '08.00 - 17.00',
        ]);

        return $partner;
    }
}
