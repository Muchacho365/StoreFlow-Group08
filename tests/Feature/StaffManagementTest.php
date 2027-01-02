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

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    private Branch $branch;

    private array $roles;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $this->business = Business::create([
            'name' => 'StoreFlow Test Shop',
            'slug' => 'storeflow-test-shop',
            'currency' => 'GHS',
            'is_active' => true,
        ]);

        $this->branch = $this->makeBranch($this->business, 'Main Branch', 'MAIN');
        $this->roles = Role::query()->get()->keyBy('name')->all();
    }

    private function makeBranch(Business $business, string $name, string $code): Branch
    {
        $branch = new Branch([
            'name' => $name,
            'code' => $code,
            'is_main' => $code === 'MAIN',
            'is_active' => true,
        ]);
        $branch->business_id = $business->id;
        $branch->save();

        return $branch;
    }

    private function makeUser(Business $business, string $roleName, string $email): User
    {
        $user = new User([
            'name' => ucfirst($roleName).' User',
            'email' => $email,
            'password' => 'StrongPass123!',
            'is_active' => true,
        ]);
        $user->business_id = $business->id;
        $user->role_id = $this->roles[$roleName]->id;
        $user->branch_id = $this->branch->business_id === $business->id ? $this->branch->id : null;
        $user->save();

        return $user;
    }

    public function test_owner_can_view_only_staff_in_their_business(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $staff = $this->makeUser($this->business, Role::CASHIER, 'cashier@shop.test');

        $otherBusiness = Business::create([
            'name' => 'Other Shop',
            'slug' => 'other-shop',
            'currency' => 'GHS',
            'is_active' => true,
        ]);
        $otherStaff = $this->makeUser($otherBusiness, Role::CASHIER, 'cashier@other.test');

        $response = $this->actingAs($owner)->get(route('users.index'));

        $response->assertOk();
        $response->assertSee($staff->email);
        $response->assertDontSee($otherStaff->email);
        $response->assertViewHas('staff', fn ($members) => $members->contains('id', $staff->id)
            && ! $members->contains('id', $owner->id)
            && ! $members->contains('id', $otherStaff->id));
    }

    public function test_owner_can_create_staff_with_only_allowed_role_and_same_business_branch(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');

        $response = $this->actingAs($owner)->post(route('users.store'), [
            'name' => 'New Cashier',
            'email' => ' NEW.CASHIER@SHOP.TEST ',
            'phone' => '0200000000',
            'role_id' => $this->roles[Role::CASHIER]->id,
            'branch_id' => $this->branch->id,
            'password' => 'NewStrongPass123!',
            'password_confirmation' => 'NewStrongPass123!',
            'business_id' => 99999,
        ]);

        $response->assertRedirect(route('users.index'));
        $this->assertDatabaseHas('users', [
            'name' => 'New Cashier',
            'email' => 'new.cashier@shop.test',
            'business_id' => $this->business->id,
            'role_id' => $this->roles[Role::CASHIER]->id,
            'branch_id' => $this->branch->id,
        ]);

        $staff = User::where('email', 'new.cashier@shop.test')->firstOrFail();
        $this->assertTrue(Hash::check('NewStrongPass123!', $staff->password));
    }

    public function test_owner_role_cannot_be_assigned_to_a_staff_account(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');

        $response = $this->actingAs($owner)
            ->from(route('users.create'))
            ->post(route('users.store'), [
                'name' => 'Escalated User',
                'email' => 'escalated@shop.test',
                'role_id' => $this->roles[Role::OWNER]->id,
                'branch_id' => $this->branch->id,
                'password' => 'NewStrongPass123!',
                'password_confirmation' => 'NewStrongPass123!',
            ]);

        $response->assertRedirect(route('users.create'));
        $response->assertSessionHasErrors('role_id');
        $this->assertDatabaseMissing('users', ['email' => 'escalated@shop.test']);
    }

    public function test_staff_cannot_be_assigned_to_another_business_branch(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $otherBusiness = Business::create([
            'name' => 'Other Shop',
            'slug' => 'other-shop',
            'currency' => 'GHS',
            'is_active' => true,
        ]);
        $otherBranch = $this->makeBranch($otherBusiness, 'Other Main', 'MAIN');

        $response = $this->actingAs($owner)
            ->from(route('users.create'))
            ->post(route('users.store'), [
                'name' => 'Wrong Branch Staff',
                'email' => 'wrong.branch@shop.test',
                'role_id' => $this->roles[Role::CASHIER]->id,
                'branch_id' => $otherBranch->id,
                'password' => 'NewStrongPass123!',
                'password_confirmation' => 'NewStrongPass123!',
            ]);

        $response->assertRedirect(route('users.create'));
        $response->assertSessionHasErrors('branch_id');
        $this->assertDatabaseMissing('users', ['email' => 'wrong.branch@shop.test']);
    }

    public function test_owner_can_update_staff_role_and_deactivate_account(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $staff = $this->makeUser($this->business, Role::CASHIER, 'cashier@shop.test');

        $this->actingAs($owner)
            ->put(route('users.update', $staff), [
                'name' => 'Updated Cashier',
                'email' => $staff->email,
                'role_id' => $this->roles[Role::STOREKEEPER]->id,
                'branch_id' => $this->branch->id,
            ])
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $staff->id,
            'name' => 'Updated Cashier',
            'role_id' => $this->roles[Role::STOREKEEPER]->id,
        ]);

        $this->actingAs($owner)
            ->patch(route('users.status', $staff))
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $staff->id,
            'is_active' => false,
        ]);
    }

    public function test_staff_management_rejects_users_from_another_business(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $otherBusiness = Business::create([
            'name' => 'Other Shop',
            'slug' => 'other-shop',
            'currency' => 'GHS',
            'is_active' => true,
        ]);
        $otherStaff = $this->makeUser($otherBusiness, Role::CASHIER, 'cashier@other.test');

        $this->actingAs($owner)
            ->get(route('users.edit', $otherStaff))
            ->assertNotFound();
    }

    public function test_roles_without_user_manage_permission_are_forbidden(): void
    {
        $cashier = $this->makeUser($this->business, Role::CASHIER, 'cashier@shop.test');

        $this->actingAs($cashier)
            ->get(route('users.index'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_before_staff_management(): void
    {
        $this->get(route('users.index'))
            ->assertRedirect(route('login'));
    }
}
