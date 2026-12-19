<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PartnerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_admin_dashboard(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_customer_cannot_open_admin_dashboard(): void
    {
        $customer = User::factory()->create(['role' => 'pelanggan']);

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_is_separated_from_customer_and_partner_pages(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('beranda'))
            ->assertForbidden();

        $this->get(route('profil'))->assertForbidden();
        $this->get(route('partner.dashboard'))->assertForbidden();
        $this->get(route('cetak'))->assertRedirect(route('admin.dashboard'));
        $this->postJson(route('orders.store'), [])->assertForbidden();
    }

    public function test_admin_home_redirects_to_the_admin_dashboard(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('welcome'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_partner_cannot_open_admin_dashboard(): void
    {
        $partner = User::factory()->create(['role' => 'mitra']);

        $this->actingAs($partner)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_dashboard_displays_account_counts(): void
    {
        $admin = $this->createAdmin();
        User::factory()->create(['role' => 'pelanggan']);
        $this->createPartner();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Admin')
            ->assertSee('Total Pelanggan')
            ->assertSee('Total Mitra')
            ->assertSee('Menunggu Persetujuan')
            ->assertSee('href="'.route('admin.customers.index').'"', false)
            ->assertSee('href="'.route('admin.partners.index').'"', false)
            ->assertSee('Kelola Pelanggan')
            ->assertDontSee('id="cartBtn"', false)
            ->assertDontSee('Dashboard Mitra');
    }

    public function test_admin_dashboard_links_open_the_matching_customer_and_partner_data(): void
    {
        $admin = $this->createAdmin();
        $customer = User::factory()->create([
            'name' => 'Nadia Pelanggan',
            'role' => 'pelanggan',
        ]);
        [, $profile] = $this->createPartner();

        $this->actingAs($admin)
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee($customer->name)
            ->assertDontSee($profile->business_name);

        $this->get(route('admin.partners.index'))
            ->assertOk()
            ->assertSee($profile->business_name)
            ->assertDontSee($customer->name);
    }

    public function test_admin_login_redirects_to_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'username' => 'admin@surabayaprint',
            'email' => null,
            'password' => Hash::make('SitiAdmin123456'),
        ]);

        $this->post(route('login.store'), [
            'login' => $admin->username,
            'password' => 'SitiAdmin123456',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_creation_command_creates_a_privileged_account(): void
    {
        $this->artisan('admin:create-user')
            ->expectsQuestion('Nama admin', 'Admin Surabaya')
            ->expectsQuestion('Username admin', 'admin@surabayaprint')
            ->expectsQuestion('Email admin', 'admin@example.test')
            ->expectsQuestion('Password admin (minimal 12 karakter, huruf dan angka)', 'SitiAdmin123456')
            ->expectsQuestion('Konfirmasi password admin', 'SitiAdmin123456')
            ->assertExitCode(0);

        $admin = User::query()->where('username', 'admin@surabayaprint')->firstOrFail();

        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('SitiAdmin123456', $admin->password));
    }

    public function test_admin_creation_command_rejects_a_weak_password(): void
    {
        $this->artisan('admin:create-user')
            ->expectsQuestion('Nama admin', 'Admin Surabaya')
            ->expectsQuestion('Username admin', 'adminsurabaya')
            ->expectsQuestion('Email admin', 'admin@example.test')
            ->expectsQuestion('Password admin (minimal 12 karakter, huruf dan angka)', 'weak1234')
            ->expectsQuestion('Konfirmasi password admin', 'weak1234')
            ->assertExitCode(1);

        $this->assertDatabaseMissing('users', ['username' => 'adminsurabaya']);
    }

    public function test_admin_can_search_customers(): void
    {
        $admin = $this->createAdmin();
        $customer = User::factory()->create([
            'name' => 'Dina Pelanggan',
            'username' => 'dinapelanggan',
            'role' => 'pelanggan',
        ]);
        User::factory()->create([
            'name' => 'Rudi Lain',
            'username' => 'rudilain',
            'role' => 'pelanggan',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.customers.index', ['q' => 'Dina']))
            ->assertOk()
            ->assertSee($customer->name)
            ->assertDontSee('Rudi Lain');
    }

    public function test_admin_can_update_customer_profile(): void
    {
        $admin = $this->createAdmin();
        $customer = User::factory()->create([
            'role' => 'pelanggan',
            'username' => 'dinapelanggan',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.customers.update', $customer), [
                'name' => 'Dina Baru',
                'username' => 'dinabaru',
                'email' => 'dina@example.test',
                'phone' => '08123456789',
                'address' => 'Jl. Baru No. 5',
            ])
            ->assertRedirect(route('admin.customers.index'));

        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'name' => 'Dina Baru',
            'username' => 'dinabaru',
            'email' => 'dina@example.test',
            'phone' => '08123456789',
            'address' => 'Jl. Baru No. 5',
        ]);
    }

    public function test_admin_can_deactivate_customer_without_deleting_order_history(): void
    {
        $admin = $this->createAdmin();
        $customer = User::factory()->create(['role' => 'pelanggan']);
        $order = Order::query()->create([
            'user_id' => $customer->id,
            'partner_slug' => 'cahaya',
            'partner_name' => 'Cahaya Print Surabaya',
            'customer_name' => 'Pelanggan',
            'customer_address' => 'Jl. Contoh No. 1',
            'items' => [],
            'subtotal' => 10000,
            'delivery_fee' => 0,
            'total' => 10000,
            'status' => 'pending_approval',
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.customers.destroy', $customer))
            ->assertRedirect(route('admin.customers.index'));

        $this->assertSoftDeleted('users', ['id' => $customer->id]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'user_id' => $customer->id]);
    }

    public function test_admin_can_edit_and_approve_a_partner(): void
    {
        $admin = $this->createAdmin();
        [$partner, $profile] = $this->createPartner();

        $this->actingAs($admin)
            ->put(route('admin.partners.update', $partner), [
                'name' => 'Pemilik Baru',
                'username' => 'mitrabaru',
                'email' => 'mitra@example.test',
                'business_name' => 'Percetakan Baru',
                'owner_name' => 'Pemilik Baru',
                'phone' => '08123456789',
                'business_address' => 'Jl. Mitra Baru No. 1',
                'district' => 'Tegalsari',
                'operating_hours' => '08.00 - 17.00',
            ])
            ->assertRedirect(route('admin.partners.index'));

        $this->actingAs($admin)
            ->post(route('admin.partners.approve', $profile))
            ->assertRedirect(route('admin.partners.index'));

        $this->assertDatabaseHas('users', [
            'id' => $partner->id,
            'name' => 'Pemilik Baru',
            'username' => 'mitrabaru',
        ]);
        $this->assertDatabaseHas('partner_profiles', [
            'id' => $profile->id,
            'business_name' => 'Percetakan Baru',
            'approval_status' => 'approved',
        ]);
    }

    public function test_admin_can_reject_a_partner(): void
    {
        $admin = $this->createAdmin();
        [, $profile] = $this->createPartner();

        $this->actingAs($admin)
            ->post(route('admin.partners.reject', $profile))
            ->assertRedirect(route('admin.partners.index'));

        $this->assertDatabaseHas('partner_profiles', [
            'id' => $profile->id,
            'approval_status' => 'rejected',
        ]);
    }

    public function test_admin_cannot_approve_a_partner_before_setup_is_completed(): void
    {
        $admin = $this->createAdmin();
        [, $profile] = $this->createPartner();
        $profile->update(['setup_completed_at' => null]);

        $this->actingAs($admin)
            ->post(route('admin.partners.approve', $profile))
            ->assertRedirect(route('admin.partners.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('partner_profiles', [
            'id' => $profile->id,
            'approval_status' => 'pending',
        ]);
    }

    public function test_public_registration_cannot_create_an_admin_role(): void
    {
        $this->post(route('register.store'), [
            'identity_type' => 'username',
            'username' => 'untrustedadmin',
            'email' => '',
            'password' => 'ValidPass123',
            'password_confirmation' => 'ValidPass123',
            'role' => 'admin',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['username' => 'untrustedadmin']);
    }

    public function test_admin_can_filter_partner_accounts_by_approval_status(): void
    {
        $admin = $this->createAdmin();
        [$partner, $profile] = $this->createPartner();

        $this->actingAs($admin)
            ->get(route('admin.partners.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee($profile->business_name)
            ->assertSee('Menunggu');
    }

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'username' => 'adminsurabaya',
        ]);
    }

    /**
     * @return array{0: User, 1: PartnerProfile}
     */
    private function createPartner(): array
    {
        $partner = User::factory()->create([
            'role' => 'mitra',
            'username' => 'mitrasurabaya',
        ]);

        $profile = PartnerProfile::query()->create([
            'user_id' => $partner->id,
            'business_name' => 'Percetakan Contoh',
            'owner_name' => $partner->name,
            'phone' => '08123456789',
            'business_address' => 'Jl. Mitra No. 1',
            'district' => 'Surabaya',
            'operating_hours' => '08.00 - 17.00',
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

        return [$partner, $profile];
    }
}
