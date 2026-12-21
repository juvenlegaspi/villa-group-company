<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Division;
use App\Models\User;
use App\Models\Vessel;
use App\Models\VoyageLogHeader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShippingTvDisplayTest extends TestCase
{
    use RefreshDatabase;

    private function account(bool $tv = true): User
    {
        $division = Division::firstOrCreate(['name' => 'Villa shipping Lines']);
        $department = Department::firstOrCreate(['division_id' => $division->id, 'name' => 'TV Display']);
        $user = new User;
        $user->forceFill([
            'name' => 'Shipping', 'lastname' => $tv ? 'TV' : 'Admin',
            'username' => $tv ? 'test-tv' : 'test-admin', 'email' => $tv ? 'tv@example.test' : 'admin@example.test',
            'password' => 'test-password-123', 'role' => $tv ? 'staff' : 'admin', 'is_admin' => ! $tv,
            'is_shipping_tv' => $tv, 'division_id' => $division->id, 'department_id' => $department->id,
            'status' => true, 'must_change_password' => false,
        ])->save();

        return $user;
    }

    public function test_tv_login_is_remembered_and_redirects_directly_to_the_map(): void
    {
        $user = $this->account();
        $this->post('/login', ['username' => $user->username, 'password' => 'test-password-123'])
            ->assertRedirect(route('shipping.tv.map'))->assertCookie(Auth::guard()->getRecallerName());
        $this->assertAuthenticatedAs($user);
        $this->get(route('shipping.tv.map'))->assertOk()->assertSee('Live Voyage Map')
            ->assertDontSee('User Management')->assertDontSee('Performance summary');
    }

    public function test_tv_can_only_read_its_map_feed_and_weather(): void
    {
        $user = $this->account();
        $vessel = Vessel::create(['vessel_name' => 'MV TV Test']);
        VoyageLogHeader::create([
            'vessel_id' => $vessel->id, 'voyage_no' => 'TV-001', 'status' => 'SAILING',
            'current_latitude' => 10.3, 'current_longitude' => 123.9,
        ]);
        $this->actingAs($user)->getJson(route('shipping.tv.feed'))->assertOk()
            ->assertJsonPath('tracks.0.vessel', 'MV TV Test')->assertHeader('Cache-Control', 'must-revalidate, no-cache, no-store, private');
        Http::fake(['*' => Http::response([], 200)]);
        $this->getJson(route('shipping.tv.weather', ['lat' => 10.3, 'lng' => 123.9]))->assertOk()->assertJsonPath('available', false);
        foreach (['companies', 'dashboard'] as $route) {
            $this->get(route($route))->assertRedirect(route('shipping.tv.map'));
        }
        foreach (['vessels.index', 'shipping.pms.index', 'shipping.calendar', 'users.index', 'dry-docking.index', 'shipping.applications', 'vessel-certificates.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
        $this->get(route('division.dashboard', 'Villa shipping Lines'))->assertForbidden();
        $this->post(route('fuel.rob.store'), [])->assertForbidden();
        $this->post(route('shipping.calendar.events.store'), [])->assertForbidden();
        $this->post(route('profile.update'), [])->assertForbidden();
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_guest_and_normal_users_cannot_use_the_tv_endpoints(): void
    {
        $this->get(route('shipping.tv.map'))->assertRedirect(route('login'));
        $this->getJson(route('shipping.tv.feed'))->assertUnauthorized();
        $this->actingAs($this->account(false))->get(route('shipping.tv.map'))->assertForbidden();
        $this->getJson(route('shipping.tv.feed'))->assertForbidden();
        $this->getJson(route('shipping.tv.weather', ['lat' => 10, 'lng' => 123]))->assertForbidden();
        $this->get(route('companies'))->assertOk();
    }

    public function test_tv_restriction_still_applies_if_role_or_permissions_are_changed(): void
    {
        $user = $this->account();
        $user->update(['role' => 'admin', 'is_admin' => true]);
        $this->actingAs($user)->get(route('users.index'))->assertForbidden();
        $this->post(route('vessels.store'), [])->assertForbidden();
        $this->get(route('shipping.tv.map'))->assertOk();
    }

    public function test_inactive_tv_loses_access_and_password_change_returns_to_map(): void
    {
        $user = $this->account();
        $user->update(['must_change_password' => true]);
        $this->actingAs($user)->get(route('shipping.tv.map'))->assertRedirect('/change-password');
        $this->get(route('password.change'))->assertOk();
        $this->post(route('password.update'), ['password' => 'new-tv-password-123', 'password_confirmation' => 'new-tv-password-123'])
            ->assertRedirect(route('shipping.tv.map'));
        $user->update(['status' => false]);
        $this->get(route('shipping.tv.feed'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_provisioning_is_repeatable_and_never_overwrites_an_unrelated_account(): void
    {
        $admin = $this->account(false);
        $this->assertSame(0, Artisan::call('shipping:tv-account'));
        $output = Artisan::output();
        preg_match('/Password: ([a-zA-Z0-9]+)/', $output, $matches);
        $tv = User::where('username', 'villa-shipping-tv')->sole();
        $this->assertTrue($tv->is_shipping_tv);
        $this->assertFalse($tv->is_admin);
        $this->assertTrue(Hash::check($matches[1], $tv->password));
        $this->assertNull($tv->position_id);
        $this->assertNull($tv->access_role_id);
        $hash = $tv->password;
        $this->assertSame(0, Artisan::call('shipping:tv-account'));
        $this->assertSame($hash, $tv->fresh()->password);
        $this->assertSame(1, Artisan::call('shipping:tv-account', ['username' => $admin->username]));
        $this->assertFalse($admin->fresh()->is_shipping_tv);
        $this->assertSame(0, Artisan::call('shipping:tv-account', ['--reset-password' => true]));
        $this->assertNotSame($hash, $tv->fresh()->password);
    }
}
