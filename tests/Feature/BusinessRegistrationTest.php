<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BusinessRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);
    }

    public function test_registration_page_renders_successfully(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();
        $response->assertSee('Create your StoreFlow business');
        $response->assertSee('Create Business Account');
        $response->assertSee('GHS');
    }

    public function test_valid_registration_creates_business_main_branch_and_owner_atomically(): void
    {
        $response = $this->post(route('register.store'), [
            'business_name' => 'Takoradi Mart Ltd',
            'business_email' => '',
            'business_phone' => '+233 24 111 2222',
            'business_address' => 'Market Circle, Takoradi',
            'currency' => 'GHS',
            'name' => 'Ama Mensah',
            'email' => 'AMA@EXAMPLE.COM',
            'phone' => '+233 55 333 4444',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('success', 'Your business account has been created.');

        $business = Business::where('slug', 'takoradi-mart-ltd')->first();
        $this->assertNotNull($business);
        $this->assertSame('Takoradi Mart Ltd', $business->name);
        $this->assertSame('ama@example.com', $business->email);
        $this->assertSame('+233 24 111 2222', $business->phone);
        $this->assertSame('GHS', $business->currency);
        $this->assertTrue($business->is_active);

        $branch = Branch::withoutBusinessScope()
            ->where('business_id', $business->id)
            ->first();
        $this->assertNotNull($branch);
        $this->assertSame('Main Branch', $branch->name);
        $this->assertSame('MAIN', $branch->code);
        $this->assertTrue($branch->is_main);
        $this->assertTrue($branch->is_active);

        $ownerRole = Role::where('name', Role::OWNER)->firstOrFail();
        $user = User::where('email', 'ama@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame($business->id, $user->business_id);
        $this->assertSame($ownerRole->id, $user->role_id);
        $this->assertSame($branch->id, $user->branch_id);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('StrongPass123!', $user->password));

        $this->assertAuthenticatedAs($user);
        $this->assertCount(1, Branch::all());
        $this->assertSame($branch->id, Branch::first()->id);
    }

    public function test_duplicate_business_names_receive_unique_slugs(): void
    {
        $this->post(route('register.store'), [
            'business_name' => 'Harbor Goods',
            'name' => 'First Owner',
            'email' => 'first@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertRedirect();

        auth()->logout();

        $this->post(route('register.store'), [
            'business_name' => 'Harbor Goods',
            'name' => 'Second Owner',
            'email' => 'second@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertRedirect();

        $slugs = Business::orderBy('id')->pluck('slug')->all();
        $this->assertSame(['harbor-goods', 'harbor-goods-2'], $slugs);
    }

    public function test_spoofed_tenant_role_and_branch_fields_are_ignored(): void
    {
        $otherBusiness = Business::create([
            'name' => 'Other Store',
            'slug' => 'other-store',
            'currency' => 'GHS',
            'is_active' => true,
        ]);
        $cashierRole = Role::where('name', Role::CASHIER)->firstOrFail();

        $otherBranch = new Branch([
            'name' => 'Other Branch',
            'code' => 'MAIN',
            'is_main' => true,
            'is_active' => true,
        ]);
        $otherBranch->business_id = $otherBusiness->id;
        $otherBranch->save();

        $this->post(route('register.store'), [
            'business_name' => 'Clean Store',
            'business_id' => $otherBusiness->id,
            'role_id' => $cashierRole->id,
            'branch_id' => $otherBranch->id,
            'is_active' => false,
            'name' => 'Real Owner',
            'email' => 'owner@cleanstore.test',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertRedirect();

        $user = User::where('email', 'owner@cleanstore.test')->firstOrFail();
        $ownerRole = Role::where('name', Role::OWNER)->firstOrFail();

        $this->assertNotSame($otherBusiness->id, $user->business_id);
        $this->assertSame($ownerRole->id, $user->role_id);
        $this->assertNotSame($otherBranch->id, $user->branch_id);
        $this->assertTrue($user->is_active);
        $this->assertCount(1, Branch::all());
        $this->assertSame($user->business_id, Branch::first()->business_id);
    }

    public function test_validation_rejects_duplicate_email_invalid_currency_and_password_mismatch(): void
    {
        User::create([
            'name' => 'Existing User',
            'email' => 'taken@example.com',
            'password' => 'StrongPass123!',
            'is_active' => true,
        ]);

        $response = $this->from(route('register'))->post(route('register.store'), [
            'business_name' => '',
            'currency' => 'ZZZ',
            'name' => 'New Owner',
            'email' => 'taken@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'Mismatch123!',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors(['business_name', 'currency', 'email', 'password']);
        $this->assertGuest();
        $this->assertSame(0, Business::count());
        $this->assertSame(0, Branch::withoutBusinessScope()->count());
    }

    public function test_registration_rolls_back_atomically_when_owner_role_is_missing(): void
    {
        Role::where('name', Role::OWNER)->delete();

        $response = $this->post(route('register.store'), [
            'business_name' => 'Orphan Shop',
            'name' => 'No Role Owner',
            'email' => 'orphan@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ]);

        $response->assertNotFound();
        $this->assertSame(0, Business::count());
        $this->assertSame(0, Branch::withoutBusinessScope()->count());
        $this->assertSame(0, User::count());
        $this->assertGuest();
    }

    public function test_authenticated_user_cannot_access_registration_page(): void
    {
        $user = User::create([
            'name' => 'Signed In User',
            'email' => 'signedin@example.com',
            'password' => 'StrongPass123!',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('register'))
            ->assertRedirect(route('dashboard'));
    }
}
