<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_loads(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Staff Sign In');
        $response->assertSee('Shri L.D. Ramawat Travels');
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Unauthorized User',
            'email' => 'unauth@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertNotFound();
    }

    public function test_private_dashboard_requires_authentication(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_user_can_login_and_logout_with_standard_fortify(): void
    {
        $this->seed(RoleSeeder::class);

        $user = User::factory()->create([
            'password' => Hash::make('SecretPass123!'),
        ]);
        $user->assignRole('Admin');

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'SecretPass123!',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect('/admin/dashboard');

        $this->get(route('dashboard'))->assertRedirect('/admin/dashboard');

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertSee($user->name)
            ->assertDontSee('Phase 0.1 Authentication Foundation')
            ->assertDontSee('Journey Made Better');

        $logoutResponse = $this->post(route('logout'));
        $this->assertGuest();
        $logoutResponse->assertRedirect('/');
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('CorrectPass123!'),
        ]);

        $response = $this->from(route('login'))->post('/login', [
            'email' => $user->email,
            'password' => 'WrongPassword',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
    }

    public function test_forgot_password_and_password_reset_work(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPassword123!'),
        ]);

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Reset Your Password');

        $this->post(route('password.email'), [
            'email' => $user->email,
        ])->assertSessionHasNoErrors();

        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Set New Password');

        $resetResponse = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $resetResponse->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
    }

    public function test_role_based_authorization_works(): void
    {
        $this->seed(RoleSeeder::class);

        $this->assertDatabaseHas('roles', ['name' => 'Admin']);
        $this->assertDatabaseHas('roles', ['name' => 'Booking Staff']);
        $this->assertDatabaseHas('roles', ['name' => 'Accounts Staff']);

        Route::middleware(['web', 'auth', 'role:Admin'])->get('/_test-admin-only', fn () => response('OK'));

        $staff = User::factory()->create();
        $staff->assignRole('Booking Staff');
        $this->actingAs($staff)->get('/_test-admin-only')->assertForbidden();

        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        $this->actingAs($admin)->get('/_test-admin-only')->assertOk();
    }

    public function test_no_otp_routes_or_middleware_remain_active(): void
    {
        $this->assertFalse(Route::has('otp.verify'));
        $this->assertFalse(Route::has('otp.verify.submit'));
        $this->assertFalse(Route::has('otp.resend'));
        $this->assertArrayNotHasKey('otp.verified', app('router')->getMiddleware());

        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get('/verify-otp')->assertNotFound();
        $this->post('/verify-otp', ['otp' => '123456'])->assertNotFound();
        $this->post('/verify-otp/resend')->assertNotFound();
    }
}
