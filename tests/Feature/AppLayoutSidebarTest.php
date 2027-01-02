<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AppLayoutSidebarTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);

        $this->business = Business::create([
            'name' => 'Takoradi Mart',
            'slug' => 'takoradi-mart',
            'currency' => 'GHS',
            'is_active' => true,
        ]);
    }

    private function makeUserWithRole(?string $roleName, string $email): User
    {
        $user = new User([
            'name' => ucfirst($roleName ?? 'Guest').' User',
            'email' => $email,
            'password' => 'password123',
            'is_active' => true,
        ]);

        $user->business_id = $this->business->id;
        $user->role_id = $roleName
            ? Role::where('name', $roleName)->value('id')
            : null;
        $user->save();

        return $user->load(['business', 'role']);
    }

    private function renderLayout(string $title = 'Dashboard', string $body = 'Hello StoreFlow'): string
    {
        return Blade::render(
            '<x-layouts.app :title="$title">{{ $body }}</x-layouts.app>',
            ['title' => $title, 'body' => $body]
        );
    }

    public function test_navigation_config_uses_only_canonical_role_seeder_permissions(): void
    {
        $sections = config('navigation.sections', []);

        $this->assertNotEmpty($sections);

        foreach ($sections as $section) {
            foreach ($section['items'] as $item) {
                $this->assertContains(
                    $item['permission'],
                    RoleSeeder::PERMISSIONS,
                    "Navigation item [{$item['label']}] uses unknown permission [{$item['permission']}]."
                );
            }
        }
    }

    public function test_owner_sees_all_navigation_sections_and_business_context(): void
    {
        $owner = $this->makeUserWithRole(Role::OWNER, 'owner@storeflow.test');
        $this->actingAs($owner);

        $html = $this->renderLayout('Overview', 'Owner content');

        $this->assertStringContainsString('Takoradi Mart', $html);
        $this->assertStringContainsString('Owner User', $html);
        $this->assertStringContainsString('Owner content', $html);
        $this->assertStringContainsString('Dashboard', $html);
        $this->assertStringContainsString('Point of Sale', $html);
        $this->assertStringContainsString('Stock Movements', $html);
        $this->assertStringContainsString('Reports', $html);
        $this->assertStringContainsString('Administration', $html);
        $this->assertStringContainsString('Branches', $html);
        $this->assertStringContainsString('Staff &amp; Roles', $html);
        $this->assertStringContainsString('Business Settings', $html);
    }

    public function test_manager_sees_operations_and_reports_but_not_administration(): void
    {
        $manager = $this->makeUserWithRole(Role::MANAGER, 'manager@storeflow.test');
        $this->actingAs($manager);

        $html = $this->renderLayout();

        $this->assertStringContainsString('Point of Sale', $html);
        $this->assertStringContainsString('Purchases', $html);
        $this->assertStringContainsString('Expenses', $html);
        $this->assertStringContainsString('Reports', $html);
        $this->assertStringNotContainsString('Administration', $html);
        $this->assertStringNotContainsString('Branches', $html);
        $this->assertStringNotContainsString('Staff &amp; Roles', $html);
        $this->assertStringNotContainsString('Business Settings', $html);
    }

    public function test_cashier_sees_only_front_desk_and_allowed_catalog_links(): void
    {
        $cashier = $this->makeUserWithRole(Role::CASHIER, 'cashier@storeflow.test');
        $this->actingAs($cashier);

        $html = $this->renderLayout();

        $this->assertStringContainsString('Dashboard', $html);
        $this->assertStringContainsString('Point of Sale', $html);
        $this->assertStringContainsString('Sales History', $html);
        $this->assertStringContainsString('Customers', $html);
        $this->assertStringContainsString('Payments', $html);
        $this->assertStringContainsString('Products', $html);
        $this->assertStringContainsString('Categories', $html);
        $this->assertStringContainsString('Alerts', $html);

        $this->assertStringNotContainsString('Suppliers', $html);
        $this->assertStringNotContainsString('Purchases', $html);
        $this->assertStringNotContainsString('Stock Movements', $html);
        $this->assertStringNotContainsString('Expenses', $html);
        $this->assertStringNotContainsString('Reports', $html);
        $this->assertStringNotContainsString('Administration', $html);
    }

    public function test_storekeeper_sees_only_inventory_and_receiving_links(): void
    {
        $storekeeper = $this->makeUserWithRole(Role::STOREKEEPER, 'storekeeper@storeflow.test');
        $this->actingAs($storekeeper);

        $html = $this->renderLayout();

        $this->assertStringContainsString('Dashboard', $html);
        $this->assertStringContainsString('Products', $html);
        $this->assertStringContainsString('Categories', $html);
        $this->assertStringContainsString('Suppliers', $html);
        $this->assertStringContainsString('Purchases', $html);
        $this->assertStringContainsString('Stock Movements', $html);
        $this->assertStringContainsString('Alerts', $html);

        $this->assertStringNotContainsString('Point of Sale', $html);
        $this->assertStringNotContainsString('Sales History', $html);
        $this->assertStringNotContainsString('Customers', $html);
        $this->assertStringNotContainsString('Payments', $html);
        $this->assertStringNotContainsString('Expenses', $html);
        $this->assertStringNotContainsString('Reports', $html);
        $this->assertStringNotContainsString('Administration', $html);
    }

    public function test_user_without_role_sees_no_privileged_navigation_links(): void
    {
        $user = $this->makeUserWithRole(null, 'norole@storeflow.test');
        $this->actingAs($user);

        $html = $this->renderLayout();

        $this->assertStringContainsString('No modules available for your role.', $html);
        $this->assertStringNotContainsString('Point of Sale', $html);
        $this->assertStringNotContainsString('Products', $html);
        $this->assertStringNotContainsString('Business Settings', $html);
    }

    public function test_registered_route_renders_active_anchor_and_flash_message_renders(): void
    {
        Route::get('/__test-dashboard', fn () => Blade::render('<x-layouts.app title="Home">Body</x-layouts.app>'))
            ->name('dashboard');

        app('router')->getRoutes()->refreshNameLookups();

        $owner = $this->makeUserWithRole(Role::OWNER, 'active@storeflow.test');

        $response = $this->actingAs($owner)
            ->withSession(['success' => 'Product saved successfully.'])
            ->get('/__test-dashboard');

        $response->assertOk();
        $response->assertSee('aria-current="page"', false);
        $response->assertSee('/__test-dashboard', false);
        $response->assertSee('Product saved successfully.');
    }
}
