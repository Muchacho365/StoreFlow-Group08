<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseReceivingTest extends TestCase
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

        $this->business = $this->makeBusiness('StoreFlow Test Shop', 'storeflow-test-shop');
        $this->branch = $this->makeBranch($this->business);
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

    private function makeBranch(Business $business): Branch
    {
        $branch = new Branch([
            'name' => 'Main Branch',
            'code' => 'MAIN',
            'is_main' => true,
            'is_active' => true,
        ]);
        $branch->business_id = $business->id;
        $branch->save();

        return $branch;
    }

    private function makeUser(Business $business, string $roleName, string $email, ?Branch $branch = null): User
    {
        $user = new User([
            'name' => ucfirst($roleName).' User',
            'email' => $email,
            'password' => 'StrongPass123!',
            'is_active' => true,
        ]);
        $user->business_id = $business->id;
        $user->role_id = $this->roles[$roleName]->id;
        $user->branch_id = $branch?->id;
        $user->save();

        return $user;
    }

    private function makeSupplier(Business $business): Supplier
    {
        $supplier = new Supplier([
            'name' => 'Accra Wholesale Ltd.',
            'is_active' => true,
        ]);
        $supplier->business_id = $business->id;
        $supplier->save();

        return $supplier;
    }

    private function makeProduct(
        Business $business,
        string $sku = 'RICE-5KG',
        string $name = 'Premium Rice',
        int $quantity = 4
    ): Product {
        $product = new Product([
            'sku' => $sku,
            'name' => $name,
            'unit' => 'bag',
            'cost_price' => '20.00',
            'selling_price' => '30.00',
            'reorder_level' => 5,
            'is_active' => true,
        ]);
        $product->business_id = $business->id;
        $product->quantity = $quantity;
        $product->save();

        return $product;
    }

    private function makeOtherBusinessBranch(Business $business): Branch
    {
        return $this->makeBranch($business);
    }

    private function validPayload(Product $product, array $overrides = []): array
    {
        return array_replace([
            'reference_number' => 'GRN-2027-001',
            'supplier_id' => null,
            'branch_id' => $this->branch->id,
            'purchased_at' => now()->format('Y-m-d\TH:i'),
            'notes' => 'Delivery received in good condition.',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 6,
                    'unit_cost' => '22.50',
                ],
            ],
        ], $overrides);
    }

    public function test_owner_can_open_receive_form_and_purchase_history(): void
    {
        $user = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test', $this->branch);
        $product = $this->makeProduct($this->business);

        $this->actingAs($user)
            ->get(route('purchases.create'))
            ->assertOk()
            ->assertSee('Receive a purchase')
            ->assertSee('Items received')
            ->assertSee('Premium Rice');

        $this->post(route('purchases.store'), $this->validPayload($product));

        $this->get(route('purchases.index'))
            ->assertOk()
            ->assertSee('Purchase receipts')
            ->assertSee('GRN-2027-001');
    }

    public function test_receiving_stock_creates_purchase_item_and_stock_movement_atomically(): void
    {
        $user = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test', $this->branch);
        $supplier = $this->makeSupplier($this->business);
        $product = $this->makeProduct($this->business);

        $response = $this->actingAs($user)
            ->post(route('purchases.store'), $this->validPayload($product, [
                'supplier_id' => $supplier->id,
            ]));

        $purchase = Purchase::query()->where('reference_number', 'GRN-2027-001')->firstOrFail();

        $response->assertRedirect(route('purchases.show', $purchase))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('purchases', [
            'id' => $purchase->id,
            'business_id' => $this->business->id,
            'branch_id' => $this->branch->id,
            'supplier_id' => $supplier->id,
            'user_id' => $user->id,
            'reference_number' => 'GRN-2027-001',
            'status' => 'received',
            'subtotal' => '135.00',
            'total_amount' => '135.00',
        ]);
        $this->assertDatabaseHas('purchase_items', [
            'purchase_id' => $purchase->id,
            'business_id' => $this->business->id,
            'product_id' => $product->id,
            'quantity' => 6,
            'unit_cost' => '22.50',
            'line_total' => '135.00',
        ]);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'quantity' => 10,
            'cost_price' => '22.50',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'business_id' => $this->business->id,
            'branch_id' => $this->branch->id,
            'product_id' => $product->id,
            'user_id' => $user->id,
            'movement_type' => 'purchase',
            'quantity_change' => 6,
            'quantity_before' => 4,
            'quantity_after' => 10,
            'unit_cost' => '22.50',
            'reference_type' => 'purchase',
            'reference_id' => $purchase->id,
        ]);
    }

    public function test_receipt_page_shows_purchase_items_and_movement_log(): void
    {
        $user = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test', $this->branch);
        $product = $this->makeProduct($this->business);

        $this->actingAs($user)->post(route('purchases.store'), $this->validPayload($product));

        $purchase = Purchase::query()->where('reference_number', 'GRN-2027-001')->firstOrFail();

        $this->get(route('purchases.show', $purchase))
            ->assertOk()
            ->assertSee('Received purchase items')
            ->assertSee('Stock movement log')
            ->assertSee('Premium Rice')
            ->assertSee('+6');
    }

    public function test_duplicate_purchase_reference_is_rejected_for_the_same_business(): void
    {
        $user = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test', $this->branch);
        $product = $this->makeProduct($this->business);

        $this->actingAs($user)->post(route('purchases.store'), $this->validPayload($product));

        $this->from(route('purchases.create'))
            ->post(route('purchases.store'), $this->validPayload($product))
            ->assertRedirect(route('purchases.create'))
            ->assertSessionHasErrors('reference_number');

        $this->assertDatabaseCount('purchases', 1);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'quantity' => 10]);
    }

    public function test_reference_number_is_trimmed_before_duplicate_validation(): void
    {
        $user = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test', $this->branch);
        $product = $this->makeProduct($this->business);

        $this->actingAs($user)->post(route('purchases.store'), $this->validPayload($product));

        $this->from(route('purchases.create'))
            ->post(route('purchases.store'), $this->validPayload($product, [
                'reference_number' => ' grn-2027-001 ',
            ]))
            ->assertRedirect(route('purchases.create'))
            ->assertSessionHasErrors('reference_number');

        $this->assertDatabaseCount('purchases', 1);
    }

    public function test_same_reference_number_is_allowed_in_different_businesses(): void
    {
        $user = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test', $this->branch);
        $product = $this->makeProduct($this->business);

        $otherBusiness = $this->makeBusiness('Other Shop', 'other-shop');
        $otherBranch = $this->makeOtherBusinessBranch($otherBusiness);
        $otherUser = $this->makeUser($otherBusiness, Role::OWNER, 'owner@other.test', $otherBranch);
        $otherProduct = $this->makeProduct($otherBusiness, 'OTHER-1', 'Other Product');

        $this->actingAs($user)->post(route('purchases.store'), $this->validPayload($product));
        $this->actingAs($otherUser)->post(route('purchases.store'), $this->validPayload($otherProduct, [
            'branch_id' => $otherBranch->id,
        ]));

        $this->assertDatabaseCount('purchases', 2);
        $this->assertDatabaseHas('purchases', [
            'business_id' => $this->business->id,
            'reference_number' => 'GRN-2027-001',
        ]);
        $this->assertDatabaseHas('purchases', [
            'business_id' => $otherBusiness->id,
            'reference_number' => 'GRN-2027-001',
        ]);
    }

    public function test_foreign_business_product_supplier_and_branch_are_rejected(): void
    {
        $user = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test', $this->branch);
        $product = $this->makeProduct($this->business);

        $otherBusiness = $this->makeBusiness('Other Shop', 'other-shop');
        $otherBranch = $this->makeOtherBusinessBranch($otherBusiness);
        $otherProduct = $this->makeProduct($otherBusiness, 'OTHER-1', 'Other Product');
        $otherSupplier = new Supplier(['name' => 'Other Supplier', 'is_active' => true]);
        $otherSupplier->business_id = $otherBusiness->id;
        $otherSupplier->save();

        $this->actingAs($user)
            ->from(route('purchases.create'))
            ->post(route('purchases.store'), $this->validPayload($product, [
                'supplier_id' => $otherSupplier->id,
                'branch_id' => $otherBranch->id,
            ]))
            ->assertRedirect(route('purchases.create'))
            ->assertSessionHasErrors(['supplier_id', 'branch_id']);

        $this->from(route('purchases.create'))
            ->post(route('purchases.store'), $this->validPayload($otherProduct, [
                'reference_number' => 'GRN-2027-OTHER',
                'branch_id' => $this->branch->id,
            ]))
            ->assertRedirect(route('purchases.create'))
            ->assertSessionHasErrors('items.0.product_id');

        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'quantity' => 4]);
        $this->assertDatabaseHas('products', ['id' => $otherProduct->id, 'quantity' => 4]);
    }

    public function test_inactive_products_are_rejected_and_empty_lines_are_ignored(): void
    {
        $user = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test', $this->branch);
        $product = $this->makeProduct($this->business);
        $inactive = $this->makeProduct($this->business, 'INACTIVE-1', 'Inactive Product');
        $inactive->is_active = false;
        $inactive->save();

        $payload = $this->validPayload($product, [
            'items' => [
                ['product_id' => '', 'quantity' => '', 'unit_cost' => ''],
                ['product_id' => $product->id, 'quantity' => 6, 'unit_cost' => '22.50'],
            ],
        ]);

        $this->actingAs($user)
            ->post(route('purchases.store'), $payload)
            ->assertRedirect(route('purchases.show', Purchase::query()->firstOrFail()));

        $this->from(route('purchases.create'))
            ->post(route('purchases.store'), $this->validPayload($inactive, [
                'reference_number' => 'GRN-2027-002',
            ]))
            ->assertRedirect(route('purchases.create'))
            ->assertSessionHasErrors('items.0.product_id');
    }

    public function test_duplicate_products_in_one_receipt_are_rejected(): void
    {
        $user = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test', $this->branch);
        $product = $this->makeProduct($this->business);

        $payload = $this->validPayload($product, [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2, 'unit_cost' => '20.00'],
                ['product_id' => $product->id, 'quantity' => 3, 'unit_cost' => '20.00'],
            ],
        ]);

        $this->actingAs($user)
            ->from(route('purchases.create'))
            ->post(route('purchases.store'), $payload)
            ->assertRedirect(route('purchases.create'))
            ->assertSessionHasErrors('items.1.product_id');

        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'quantity' => 4]);
    }

    public function test_quantity_overflow_rolls_back_the_entire_receipt(): void
    {
        $user = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test', $this->branch);
        $product = $this->makeProduct($this->business, quantity: 4294967290);

        $this->actingAs($user)
            ->from(route('purchases.create'))
            ->post(route('purchases.store'), $this->validPayload($product, [
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 10, 'unit_cost' => '22.50'],
                ],
            ]))
            ->assertRedirect(route('purchases.create'))
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseCount('purchase_items', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'quantity' => 4294967290]);
    }

    public function test_storekeeper_can_receive_stock(): void
    {
        $storekeeper = $this->makeUser($this->business, Role::STOREKEEPER, 'storekeeper@shop.test', $this->branch);
        $product = $this->makeProduct($this->business);

        $this->actingAs($storekeeper)
            ->post(route('purchases.store'), $this->validPayload($product))
            ->assertRedirect(route('purchases.show', Purchase::query()->firstOrFail()))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'quantity' => 10]);
    }

    public function test_cashier_cannot_view_purchases_or_receive_stock(): void
    {
        $cashier = $this->makeUser($this->business, Role::CASHIER, 'cashier@shop.test', $this->branch);

        $this->actingAs($cashier)
            ->get(route('purchases.index'))
            ->assertForbidden();

        $this->post(route('purchases.store'), [])->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('purchases.index'))
            ->assertRedirect(route('login'));
    }

    public function test_user_without_business_fails_closed(): void
    {
        $user = new User([
            'name' => 'Unassigned User',
            'email' => 'unassigned@shop.test',
            'password' => 'StrongPass123!',
            'is_active' => true,
        ]);
        $user->role_id = $this->roles[Role::OWNER]->id;
        $user->save();

        $this->actingAs($user)
            ->get(route('purchases.index'))
            ->assertForbidden();
    }
}
