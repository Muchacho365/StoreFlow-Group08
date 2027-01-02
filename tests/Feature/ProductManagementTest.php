<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductManagementTest extends TestCase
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

    private function makeCategory(Business $business, string $name): Category
    {
        $category = new Category([
            'name' => $name,
            'slug' => strtolower(str_replace(' ', '-', $name)),
            'is_active' => true,
        ]);
        $category->business_id = $business->id;
        $category->save();

        return $category;
    }

    private function makeProduct(Business $business, string $sku = 'RICE-5KG', string $name = 'Premium Rice'): Product
    {
        $product = new Product([
            'sku' => $sku,
            'name' => $name,
            'unit' => 'pcs',
            'cost_price' => 20,
            'selling_price' => 30,
            'reorder_level' => 5,
            'is_active' => true,
        ]);
        $product->business_id = $business->id;
        $product->save();

        return $product;
    }

    public function test_product_list_is_scoped_to_the_authenticated_business(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $this->makeProduct($this->business);

        $otherBusiness = $this->makeBusiness('Other Shop', 'other-shop');
        $this->makeProduct($otherBusiness, 'OTHER-1', 'Other Product');

        $this->actingAs($owner)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('RICE-5KG')
            ->assertDontSee('OTHER-1');
    }

    public function test_owner_can_open_product_create_and_edit_forms(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $product = $this->makeProduct($this->business);

        $this->actingAs($owner)
            ->get(route('products.create'))
            ->assertOk()
            ->assertSee('Create product')
            ->assertSee('SKU')
            ->assertSee('Reorder level');

        $this->get(route('products.edit', $product))
            ->assertOk()
            ->assertSee('Update product')
            ->assertSee('Current quantity');
    }

    public function test_owner_can_create_product_with_normalized_sku_and_category(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $category = $this->makeCategory($this->business, 'Groceries');

        $this->actingAs($owner)
            ->post(route('products.store'), [
                'sku' => ' rice-5kg ',
                'name' => 'Premium Rice 5kg',
                'category_id' => $category->id,
                'barcode' => '123456789',
                'unit' => 'bag',
                'cost_price' => '24.50',
                'selling_price' => '32.00',
                'reorder_level' => 8,
                'description' => 'Premium long-grain rice.',
                'is_active' => '1',
                'quantity' => 500,
                'business_id' => 99999,
            ])
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('products', [
            'business_id' => $this->business->id,
            'category_id' => $category->id,
            'sku' => 'RICE-5KG',
            'name' => 'Premium Rice 5kg',
            'quantity' => 0,
            'reorder_level' => 8,
        ]);
    }

    public function test_same_sku_can_exist_in_different_businesses(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $otherBusiness = $this->makeBusiness('Other Shop', 'other-shop');
        $this->makeProduct($otherBusiness, 'RICE-5KG', 'Other Rice');

        $this->actingAs($owner)
            ->post(route('products.store'), [
                'sku' => 'RICE-5KG',
                'name' => 'Store A Rice',
                'unit' => 'bag',
                'cost_price' => 20,
                'selling_price' => 30,
                'reorder_level' => 0,
            ])
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('products', [
            'business_id' => $this->business->id,
            'sku' => 'RICE-5KG',
            'name' => 'Store A Rice',
        ]);
    }

    public function test_duplicate_sku_within_the_same_business_is_rejected(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $this->makeProduct($this->business);

        $this->actingAs($owner)
            ->from(route('products.create'))
            ->post(route('products.store'), [
                'sku' => 'rice-5kg',
                'name' => 'Duplicate Rice',
                'unit' => 'bag',
                'cost_price' => 20,
                'selling_price' => 30,
                'reorder_level' => 0,
            ])
            ->assertRedirect(route('products.create'))
            ->assertSessionHasErrors('sku');

        $this->assertDatabaseCount('products', 1);
    }

    public function test_category_from_another_business_cannot_be_assigned(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $otherBusiness = $this->makeBusiness('Other Shop', 'other-shop');
        $otherCategory = $this->makeCategory($otherBusiness, 'Electronics');

        $this->actingAs($owner)
            ->from(route('products.create'))
            ->post(route('products.store'), [
                'sku' => 'ELECTRONICS-1',
                'name' => 'Television',
                'category_id' => $otherCategory->id,
                'unit' => 'pcs',
                'cost_price' => 100,
                'selling_price' => 150,
                'reorder_level' => 2,
            ])
            ->assertRedirect(route('products.create'))
            ->assertSessionHasErrors('category_id');

        $this->assertDatabaseMissing('products', ['sku' => 'ELECTRONICS-1']);
    }

    public function test_inactive_category_cannot_be_assigned_to_a_new_product(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $category = $this->makeCategory($this->business, 'Old Category');
        $category->is_active = false;
        $category->save();

        $this->actingAs($owner)
            ->from(route('products.create'))
            ->post(route('products.store'), [
                'sku' => 'INACTIVE-CATEGORY-1',
                'name' => 'Product with inactive category',
                'category_id' => $category->id,
                'unit' => 'pcs',
                'cost_price' => 1,
                'selling_price' => 2,
                'reorder_level' => 0,
            ])
            ->assertRedirect(route('products.create'))
            ->assertSessionHasErrors('category_id');
    }

    public function test_owner_can_update_product_and_reorder_level_without_changing_stock_quantity(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $product = $this->makeProduct($this->business);

        $product->quantity = 17;
        $product->save();

        $this->actingAs($owner)
            ->put(route('products.update', $product), [
                'sku' => 'rice-5kg-new',
                'name' => 'Premium Rice Updated',
                'unit' => 'bag',
                'cost_price' => '26.00',
                'selling_price' => '35.00',
                'reorder_level' => 12,
                'is_active' => '1',
                'quantity' => 0,
            ])
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'sku' => 'RICE-5KG-NEW',
            'name' => 'Premium Rice Updated',
            'cost_price' => '26.00',
            'selling_price' => '35.00',
            'reorder_level' => 12,
            'quantity' => 17,
        ]);
    }

    public function test_negative_reorder_level_and_prices_are_rejected(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');

        $this->actingAs($owner)
            ->from(route('products.create'))
            ->post(route('products.store'), [
                'sku' => 'INVALID-1',
                'name' => 'Invalid Product',
                'unit' => 'pcs',
                'cost_price' => -1,
                'selling_price' => -5,
                'reorder_level' => -1,
            ])
            ->assertRedirect(route('products.create'))
            ->assertSessionHasErrors(['cost_price', 'selling_price', 'reorder_level']);

        $this->assertDatabaseMissing('products', ['sku' => 'INVALID-1']);
    }

    public function test_user_with_product_view_permission_can_list_but_cannot_manage_products(): void
    {
        $cashier = $this->makeUser($this->business, Role::CASHIER, 'cashier@shop.test');
        $this->makeProduct($this->business);

        $this->actingAs($cashier)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('RICE-5KG')
            ->assertDontSee(route('products.create'));

        $this->post(route('products.store'), [
            'sku' => 'BLOCKED-1',
            'name' => 'Blocked Product',
            'unit' => 'pcs',
            'cost_price' => 1,
            'selling_price' => 2,
            'reorder_level' => 0,
        ])->assertForbidden();
    }

    public function test_cross_business_product_cannot_be_edited_or_deleted(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $otherBusiness = $this->makeBusiness('Other Shop', 'other-shop');
        $otherProduct = $this->makeProduct($otherBusiness, 'OTHER-1', 'Other Product');

        $this->actingAs($owner)
            ->get(route('products.edit', $otherProduct))
            ->assertNotFound();

        $this->delete(route('products.destroy', $otherProduct))
            ->assertNotFound();

        $this->assertDatabaseHas('products', ['id' => $otherProduct->id]);
    }

    public function test_product_with_stock_movement_history_cannot_be_deleted(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $product = $this->makeProduct($this->business);

        DB::table('stock_movements')->insert([
            'business_id' => $this->business->id,
            'product_id' => $product->id,
            'movement_type' => 'initial',
            'quantity_change' => 0,
            'quantity_before' => 0,
            'quantity_after' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($owner)
            ->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_product_without_history_can_be_deleted(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $product = $this->makeProduct($this->business);

        $this->actingAs($owner)
            ->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_user_without_business_fails_closed_on_product_list(): void
    {
        $owner = new User([
            'name' => 'Owner Without Business',
            'email' => 'orphan-owner@shop.test',
            'password' => 'StrongPass123!',
            'is_active' => true,
        ]);
        $owner->role_id = $this->roles[Role::OWNER]->id;
        $owner->save();

        $this->actingAs($owner)
            ->get(route('products.index'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_and_user_without_product_view_is_forbidden(): void
    {
        $this->get(route('products.index'))
            ->assertRedirect(route('login'));

        $unassigned = new User([
            'name' => 'Unassigned User',
            'email' => 'unassigned@shop.test',
            'password' => 'StrongPass123!',
            'is_active' => true,
        ]);
        $unassigned->business_id = $this->business->id;
        $unassigned->save();

        $this->actingAs($unassigned)
            ->get(route('products.index'))
            ->assertForbidden();
    }
}
