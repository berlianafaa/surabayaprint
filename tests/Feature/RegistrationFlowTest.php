<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_homepage_renders_the_same_home_content_without_account_actions(): void
    {
        $response = $this->get(route('welcome'));

        $response->assertOk()
            ->assertSee('Butuh print? Nggak perlu keluar rumah!')
            ->assertSee('Mitra Percetakan di Surabaya')
            ->assertSee('Belum ada mitra yang tersedia')
            ->assertDontSee('id="cartBtn"', false)
            ->assertDontSee('id="cartOffcanvas"', false)
            ->assertDontSee('profile-chip', false)
            ->assertDontSee('bi-chat-dots', false)
            ->assertDontSee('bi-bell', false);
    }

    public function test_authenticated_welcome_page_hides_account_actions(): void
    {
        $customer = User::factory()->create(['role' => 'pelanggan']);

        $response = $this->actingAs($customer)->get(route('welcome'));

        $response->assertOk()
            ->assertDontSee('id="cartBtn"', false)
            ->assertDontSee('id="cartOffcanvas"', false)
            ->assertDontSee('profile-chip', false)
            ->assertDontSee('bi-chat-dots', false)
            ->assertDontSee('bi-bell', false);
    }

    public function test_authenticated_homepage_keeps_account_actions(): void
    {
        $customer = User::factory()->create(['role' => 'pelanggan']);

        $response = $this->actingAs($customer)->get(route('beranda'));

        $response->assertOk()
            ->assertSee('Butuh print? Nggak perlu keluar rumah!')
            ->assertSee('id="cartBtn"', false)
            ->assertSee('id="cartOffcanvas"', false)
            ->assertSee('bi-chat-dots', false)
            ->assertSee('bi-bell', false)
            ->assertSee('profile-chip', false);
    }

    public function test_registration_page_uses_public_navigation_without_account_actions(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk()
            ->assertSee('Buat akun baru')
            ->assertSee('id="registerForm"', false)
            ->assertDontSee('id="cartBtn"', false)
            ->assertDontSee('id="cartOffcanvas"', false)
            ->assertDontSee('id="cartCheckoutModal"', false)
            ->assertDontSee('profile-chip', false)
            ->assertDontSee('bi-chat-dots', false)
            ->assertDontSee('bi-bell', false);
    }

    public function test_login_page_registration_link_opens_the_registration_form_route(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('register'));
    }

    public function test_guest_must_log_in_before_opening_order_page(): void
    {
        $customer = User::factory()->create(['role' => 'pelanggan']);

        $this->get(route('cetak'))
            ->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'login' => $customer->username,
            'password' => 'password',
        ])->assertRedirect(route('cetak'));
    }

    public function test_guest_can_open_about_page_without_account_actions(): void
    {
        $response = $this->get(route('tentang-kami'));

        $response->assertOk()
            ->assertSee('Mengenal SurabayaPrint')
            ->assertSee('Apa Itu')
            ->assertDontSee('id="cartBtn"', false)
            ->assertDontSee('profile-chip', false)
            ->assertDontSee('bi-chat-dots', false)
            ->assertDontSee('bi-bell', false);
    }
}
