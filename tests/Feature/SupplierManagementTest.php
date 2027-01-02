<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SupplierManagementTest extends TestCase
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

    private function makeSupplier(Business $business, string $name = 'Accra Wholesale Ltd.'): Supplier
    {
        $supplier = new Supplier([
            'name' => $name,
            'contact_person' => 'Ama Mensah',
            'email' => 'sales@wholesale.test',
            'phone' => '0240000000',
            'address' => 'Accra, Ghana',
            'notes' => 'Weekly deliveries',
            'is_active' => true,
        ]);
        $supplier->business_id = $business->id;
        $supplier->save();

        return $supplier;
    }

    public function test_supplier_directory_is_scoped_to_the_authenticated_business(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $this->makeSupplier($this->business);

        $otherBusiness = $this->makeBusiness('Other Shop', 'other-shop');
        $this->makeSupplier($otherBusiness, 'Other Business Supplier');

        $this->actingAs($owner)
            ->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee('Accra Wholesale Ltd.')
            ->assertDontSee('Other Business Supplier');
    }

    public function test_owner_can_open_supplier_create_and_edit_forms(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $supplier = $this->makeSupplier($this->business);

        $this->actingAs($owner)
            ->get(route('suppliers.create'))
            ->assertOk()
            ->assertSee('Create supplier')
            ->assertSee('Contact person');

        $this->get(route('suppliers.edit', $supplier))
            ->assertOk()
            ->assertSee('Update supplier')
            ->assertSee($supplier->email);
    }

    public function test_owner_can_create_supplier_with_contact_details(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');

        $this->actingAs($owner)
            ->post(route('suppliers.store'), [
                'name' => 'Tema Distributors',
                'contact_person' => 'Kojo Asare',
                'email' => 'orders@tema.test',
                'phone' => '0302000000',
                'address' => 'Tema, Ghana',
                'notes' => 'Net 30 payment terms',
                'is_active' => '1',
                'business_id' => 99999,
            ])
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('suppliers', [
            'business_id' => $this->business->id,
            'name' => 'Tema Distributors',
            'contact_person' => 'Kojo Asare',
            'email' => 'orders@tema.test',
            'phone' => '0302000000',
            'address' => 'Tema, Ghana',
            'notes' => 'Net 30 payment terms',
            'is_active' => true,
        ]);
    }

    public function test_supplier_name_is_required_and_email_must_be_valid(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');

        $this->actingAs($owner)
            ->from(route('suppliers.create'))
            ->post(route('suppliers.store'), [
                'name' => '',
                'email' => 'not-an-email',
            ])
            ->assertRedirect(route('suppliers.create'))
            ->assertSessionHasErrors(['name', 'email']);

        $this->assertDatabaseCount('suppliers', 0);
    }

    public function test_owner_can_update_supplier_and_deactivate_it(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $supplier = $this->makeSupplier($this->business);

        $this->actingAs($owner)
            ->put(route('suppliers.update', $supplier), [
                'name' => 'Accra Wholesale Group',
                'contact_person' => 'Esi Boateng',
                'email' => 'new@wholesale.test',
                'phone' => '0200000000',
                'address' => 'North Industrial Area',
                'notes' => 'Call before delivery',
            ])
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('suppliers', [
            'id' => $supplier->id,
            'name' => 'Accra Wholesale Group',
            'contact_person' => 'Esi Boateng',
            'email' => 'new@wholesale.test',
            'is_active' => false,
        ]);
    }

    public function test_owner_can_delete_unreferenced_supplier(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $supplier = $this->makeSupplier($this->business);

        $this->actingAs($owner)
            ->delete(route('suppliers.destroy', $supplier))
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('suppliers', ['id' => $supplier->id]);
    }

    public function test_supplier_linked_to_product_cannot_be_deleted(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $supplier = $this->makeSupplier($this->business);

        DB::table('products')->insert([
            'business_id' => $this->business->id,
            'supplier_id' => $supplier->id,
            'sku' => 'SUPPLIER-PRODUCT-1',
            'name' => 'Product with Supplier',
            'unit' => 'pcs',
            'cost_price' => 1,
            'selling_price' => 2,
            'quantity' => 0,
            'reorder_level' => 0,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($owner)
            ->delete(route('suppliers.destroy', $supplier))
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id]);
        $this->assertDatabaseHas('products', ['supplier_id' => $supplier->id]);
    }

    public function test_supplier_linked_to_purchase_cannot_be_deleted(): void
    {
        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $supplier = $this->makeSupplier($this->business);

        DB::table('purchases')->insert([
            'business_id' => $this->business->id,
            'supplier_id' => $supplier->id,
            'reference_number' => 'PO-SUP-001',
            'status' => 'received',
            'subtotal' => 0,
            'tax_amount' => 0,
            'discount_amount' => 0,
            'total_amount' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($owner)
            ->delete(route('suppliers.destroy', $supplier))
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id]);
        $this->assertDatabaseHas('purchases', ['supplier_id' => $supplier->id]);
    }

    public function test_storekeeper_can_manage_suppliers_but_cashier_cannot(): void
    {
        $storekeeper = $this->makeUser($this->business, Role::STOREKEEPER, 'storekeeper@shop.test');
        $cashier = $this->makeUser($this->business, Role::CASHIER, 'cashier@shop.test');

        $this->actingAs($storekeeper)
            ->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee('Supplier directory');

        $this->actingAs($cashier)
            ->get(route('suppliers.index'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_and_cross_business_supplier_is_not_accessible(): void
    {
        $this->get(route('suppliers.index'))
            ->assertRedirect(route('login'));

        $owner = $this->makeUser($this->business, Role::OWNER, 'owner@shop.test');
        $otherBusiness = $this->makeBusiness('Other Shop', 'other-shop');
        $otherSupplier = $this->makeSupplier($otherBusiness, 'Other Business Supplier');

        $this->actingAs($owner)
            ->get(route('suppliers.edit', $otherSupplier))
            ->assertNotFound();

        $this->put(route('suppliers.update', $otherSupplier), [
            'name' => 'Hijacked Supplier',
        ])->assertNotFound();

        $this->assertDatabaseHas('suppliers', ['id' => $otherSupplier->id, 'name' => 'Other Business Supplier']);
    }

    public function test_user_without_business_fails_closed_on_supplier_directory(): void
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
            ->get(route('suppliers.index'))
            ->assertForbidden();
    }
}
