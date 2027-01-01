<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Concerns\BelongsToBusiness;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class TenantIsolationAndRolesTest extends TestCase
{
    use RefreshDatabase;

    private function createCategoryFixtureModel(): Model
    {
        return new class extends Model
        {
            use BelongsToBusiness;

            protected $table = 'categories';

            protected $fillable = [
                'business_id',
                'name',
                'slug',
                'description',
                'is_active',
            ];
        };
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

    private function makeUser(?Business $business = null, ?Role $role = null, string $email = 'user@example.com'): User
    {
        $user = new User([
            'name' => 'Test User',
            'email' => $email,
            'password' => 'password123',
            'is_active' => true,
        ]);

        $user->business_id = $business?->id;
        $user->role_id = $role?->id;
        $user->save();

        return $user->refresh();
    }

    public function test_role_seeder_creates_four_roles_idempotently(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(RoleSeeder::class);

        $this->assertDatabaseCount('roles', 4);
        $this->assertEqualsCanonicalizing(
            [Role::OWNER, Role::MANAGER, Role::CASHIER, Role::STOREKEEPER],
            Role::query()->pluck('name')->all()
        );

        $owner = Role::where('name', Role::OWNER)->firstOrFail();
        $manager = Role::where('name', Role::MANAGER)->firstOrFail();
        $cashier = Role::where('name', Role::CASHIER)->firstOrFail();
        $storekeeper = Role::where('name', Role::STOREKEEPER)->firstOrFail();

        $this->assertTrue($owner->hasPermission('BUSINESS_MANAGE'));
        $this->assertTrue($owner->hasPermission('USER_MANAGE'));
        $this->assertTrue($manager->hasPermission('REPORT_VIEW'));
        $this->assertFalse($manager->hasPermission('BUSINESS_MANAGE'));
        $this->assertTrue($cashier->hasPermission('SALE_CREATE'));
        $this->assertFalse($cashier->hasPermission('STOCK_ADJUST'));
        $this->assertTrue($storekeeper->hasPermission('STOCK_ADJUST'));
        $this->assertFalse($storekeeper->hasPermission('SALE_CREATE'));

        $business = $this->makeBusiness('Accra Shop', 'accra-shop');
        $user = $this->makeUser($business, $cashier, 'cashier@example.com');

        $this->assertTrue($user->hasPermission('SALE_CREATE'));
        $this->assertFalse($user->hasPermission('BUSINESS_MANAGE'));
    }

    public function test_belongs_to_business_scopes_reads_and_overrides_spoofed_business_id(): void
    {
        $businessA = $this->makeBusiness('Tenant A', 'tenant-a');
        $businessB = $this->makeBusiness('Tenant B', 'tenant-b');
        $userA = $this->makeUser($businessA, null, 'a@example.com');

        $model = $this->createCategoryFixtureModel();

        // Seed Tenant B's record without authentication.
        $model::query()->create([
            'business_id' => $businessB->id,
            'name' => 'Electronics',
            'slug' => 'electronics',
        ]);

        // Authenticated as Tenant A: even a spoofed business_id must be overwritten.
        $this->actingAs($userA);

        $createdForA = $model::query()->create([
            'business_id' => $businessB->id,
            'name' => 'Beverages',
            'slug' => 'beverages',
        ]);

        $this->assertSame($businessA->id, $createdForA->business_id);
        $this->assertSame(['Beverages'], $model::query()->pluck('name')->all());
        $this->assertSame(['Electronics'], $model::query()->forBusiness($businessB->id)->pluck('name')->all());
        $this->assertCount(2, $model::query()->withoutBusinessScope()->get());
    }

    public function test_belongs_to_business_blocks_cross_tenant_reassignment_on_update(): void
    {
        $businessA = $this->makeBusiness('Tenant A', 'tenant-a');
        $businessB = $this->makeBusiness('Tenant B', 'tenant-b');
        $userA = $this->makeUser($businessA, null, 'owner-a@example.com');

        $this->actingAs($userA);

        $model = $this->createCategoryFixtureModel();
        $record = $model::query()->create([
            'name' => 'Groceries',
            'slug' => 'groceries',
        ]);

        $this->expectException(RuntimeException::class);

        $record->business_id = $businessB->id;
        $record->save();
    }

    public function test_authenticated_user_without_business_fails_closed_and_cannot_create(): void
    {
        $business = $this->makeBusiness('Tenant A', 'tenant-a');
        $orphanUser = $this->makeUser(null, null, 'orphan@example.com');
        $model = $this->createCategoryFixtureModel();

        $model::query()->create([
            'business_id' => $business->id,
            'name' => 'Stationery',
            'slug' => 'stationery',
        ]);

        $this->actingAs($orphanUser);

        $this->assertCount(0, $model::query()->get());

        $this->expectException(RuntimeException::class);

        $model::query()->create([
            'name' => 'Should Fail',
            'slug' => 'should-fail',
        ]);
    }
}
