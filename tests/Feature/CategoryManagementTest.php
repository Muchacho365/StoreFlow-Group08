<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    private array $roles;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $this->business = $this->makeBusiness('StoreFlow Test Shop', 'storeflow-test-shop');
        $this->roles = Role::query()->get()->keyBy('name')->all();
    }

    private function makeBusiness(string $name, string $slug): Business
    {
        return Business::create([
            'name' => $name,
            'slug' => $slug,
            'currency' => 'GHS',
            'is_active' => true,
        ]);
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
        $user->save();

        return $user;
    }

    private function makeCategory(Business $business, string $name, string $slug): Category
    {
        $category = new Category([
            'name' => $name,
            'slug' => $slug,
            'is_active' => true,
        ]);
        $category->business_id = $business->id;
        $category->save();

        return $category;
    }

    public function test_category_list_is_scoped_to_the_authenticated_business(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $this->makeCategory($this->business, 'Beverages', 'beverages');

        $otherBusiness = $this->makeBusiness('Other Shop', 'other-shop');
        $this->makeCategory($otherBusiness, 'Electronics', 'electronics');

        $this->actingAs($owner)
            ->get(route('categories.index'))
            ->assertOk()
            ->assertSee('Beverages')
            ->assertDontSee('Electronics');
    }

    public function test_owner_can_create_category_with_generated_unique_slug(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $this->makeCategory($this->business, 'Beverage', 'beverages');

        $this->actingAs($owner)
            ->post(route('categories.store'), [
                'name' => 'Beverages',
                'description' => 'Drinks and refreshments',
                'is_active' => '1',
                'business_id' => 99999,
            ])
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('categories', [
            'business_id' => $this->business->id,
            'name' => 'Beverages',
            'slug' => 'beverages-2',
            'description' => 'Drinks and refreshments',
            'is_active' => true,
        ]);
    }

    public function test_category_name_must_be_unique_within_a_business_but_not_globally(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $otherBusiness = $this->makeBusiness('Other Shop', 'other-shop');
        $this->makeCategory($otherBusiness, 'Beverages', 'beverages');

        $this->actingAs($owner)
            ->post(route('categories.store'), ['name' => 'Beverages'])
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('categories', [
            'business_id' => $this->business->id,
            'name' => 'Beverages',
        ]);
    }

    public function test_duplicate_category_name_in_same_business_is_rejected(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $this->makeCategory($this->business, 'Beverages', 'beverages');

        $this->actingAs($owner)
            ->from(route('categories.create'))
            ->post(route('categories.store'), ['name' => 'Beverages'])
            ->assertRedirect(route('categories.create'))
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('categories', 1);
    }

    public function test_owner_can_update_and_delete_a_category(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $category = $this->makeCategory($this->business, 'Drinks', 'drinks');

        $this->actingAs($owner)
            ->put(route('categories.update', $category), [
                'name' => 'Cold Drinks',
                'description' => 'Chilled drinks',
                'is_active' => '1',
            ])
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Cold Drinks',
            'slug' => 'cold-drinks',
            'description' => 'Chilled drinks',
            'is_active' => true,
        ]);

        $this->delete(route('categories.destroy', $category))
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_user_with_category_view_permission_can_list_but_not_manage_categories(): void
    {
        $cashier = $this->makeUser($this->business, Role::CASHIER, 'cashier@shop.test');
        $this->makeCategory($this->business, 'Beverages', 'beverages');

        $this->actingAs($cashier)
            ->get(route('categories.index'))
            ->assertOk()
            ->assertSee('Beverages')
            ->assertDontSee(route('categories.create'));

        $this->post(route('categories.store'), ['name' => 'Restricted'])
            ->assertForbidden();
    }

    public function test_cross_business_category_cannot_be_edited_or_deleted(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $otherBusiness = $this->makeBusiness('Other Shop', 'other-shop');
        $otherCategory = $this->makeCategory($otherBusiness, 'Electronics', 'electronics');

        $this->actingAs($owner)
            ->get(route('categories.edit', $otherCategory))
            ->assertNotFound();

        $this->delete(route('categories.destroy', $otherCategory))
            ->assertNotFound();

        $this->assertDatabaseHas('categories', ['id' => $otherCategory->id]);
    }

    public function test_guest_is_redirected_to_login_and_role_without_category_view_is_forbidden(): void
    {
        $this->get(route('categories.index'))
            ->assertRedirect(route('login'));

        $manager = $this->makeUser($this->business, Role::MANAGER, 'manager@shop.test');
        $this->actingAs($manager)
            ->get(route('categories.index'))
            ->assertOk();

        $unassigned = new User([
            'name' => 'Unassigned User',
            'email' => 'unassigned@shop.test',
            'password' => 'StrongPass123!',
            'is_active' => true,
        ]);
        $unassigned->business_id = $this->business->id;
        $unassigned->save();

        $this->actingAs($unassigned)
            ->get(route('categories.index'))
            ->assertForbidden();
    }
}
