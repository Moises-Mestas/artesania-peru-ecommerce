<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_explore_the_storefront(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('welcome')->where('auth.user', null));
    }

    public function test_guests_are_redirected_to_login_from_the_private_panels(): void
    {
        foreach (['dashboard', 'admin.dashboard', 'customer.dashboard', 'profile.edit'] as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }
    }

    public function test_customers_can_visit_their_panel_and_are_denied_admin_access(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('dashboard'))->assertRedirect(route('customer.dashboard'));
        $this->get(route('customer.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('auth.user.role', 'customer')
                ->where('auth.dashboardUrl', route('customer.dashboard', absolute: false)));
        $this->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_administrators_sign_in_to_their_panel_and_are_denied_customer_access(): void
    {
        $administrator = User::factory()->administrator()->create();

        $this->post(route('login.store'), [
            'email' => $administrator->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/dashboard')
                ->where('auth.user.role', 'administrator')
                ->where('auth.dashboardUrl', route('admin.dashboard', absolute: false)));
        $this->get(route('customer.dashboard'))->assertForbidden();
    }

    public function test_unverified_accounts_cannot_enter_their_panels(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->get(route('customer.dashboard'))
            ->assertRedirect(route('verification.notice'));

        $this->actingAs(User::factory()->administrator()->unverified()->create())
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('verification.notice'));
    }
}
