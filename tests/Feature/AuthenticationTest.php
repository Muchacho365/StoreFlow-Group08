<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);
    }

    private function makeUser(string $email = 'owner@storeflow.test', bool $active = true): User
    {
        $user = new User([
            'name' => 'Store Owner',
            'email' => $email,
            'password' => 'StrongPass123!',
            'is_active' => $active,
        ]);
        $user->role_id = Role::where('name', Role::OWNER)->value('id');
        $user->save();

        return $user;
    }

    public function test_login_page_renders_and_links_to_registration(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Welcome back');
        $response->assertSee('Sign in');
        $response->assertSee(route('register'));
    }

    public function test_user_can_sign_in_with_case_insensitive_email_and_is_redirected_to_dashboard(): void
    {
        $user = $this->makeUser();
        $previousSessionId = session()->getId();

        $response = $this->post(route('login.store'), [
            'email' => ' OWNER@STOREFLOW.TEST ',
            'password' => 'StrongPass123!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('success', 'Welcome back to StoreFlow.');
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($previousSessionId, session()->getId());
    }

    public function test_invalid_credentials_are_rejected_without_authenticating(): void
    {
        $this->makeUser();

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'owner@storeflow.test',
            'password' => 'WrongPassword123!',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_accounts_cannot_sign_in(): void
    {
        $this->makeUser(active: false);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'owner@storeflow.test',
            'password' => 'StrongPass123!',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_attempts_are_throttled_after_five_failures(): void
    {
        $this->makeUser();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.store'), [
                'email' => 'owner@storeflow.test',
                'password' => 'WrongPassword123!',
            ])->assertSessionHasErrors('email');
        }

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => 'owner@storeflow.test',
                'password' => 'StrongPass123!',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_authenticated_user_without_dashboard_permission_is_forbidden(): void
    {
        $user = User::create([
            'name' => 'Unassigned User',
            'email' => 'unassigned@storeflow.test',
            'password' => 'StrongPass123!',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertForbidden();
    }

    public function test_dashboard_requires_an_authenticated_session(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_access_dashboard_and_sign_out(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Welcome, Store Owner.');

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('success', 'You have been signed out.');

        $this->assertGuest();
    }

    public function test_user_passwords_are_hashed_and_never_stored_as_plain_text(): void
    {
        $user = $this->makeUser();

        $this->assertNotSame('StrongPass123!', $user->password);
        $this->assertTrue(Hash::check('StrongPass123!', $user->password));
    }
}
