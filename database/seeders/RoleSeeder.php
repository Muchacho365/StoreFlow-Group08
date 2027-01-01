<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Canonical permission keys grouped by domain.
     *
     * @var list<string>
     */
    public const PERMISSIONS = [
        'DASHBOARD_VIEW',
        'BUSINESS_MANAGE',
        'BRANCH_MANAGE',
        'USER_MANAGE',
        'CATEGORY_VIEW',
        'CATEGORY_MANAGE',
        'SUPPLIER_VIEW',
        'SUPPLIER_MANAGE',
        'PRODUCT_VIEW',
        'PRODUCT_MANAGE',
        'STOCK_VIEW',
        'STOCK_ADJUST',
        'PURCHASE_VIEW',
        'PURCHASE_CREATE',
        'PURCHASE_VOID',
        'CUSTOMER_VIEW',
        'CUSTOMER_MANAGE',
        'SALE_VIEW',
        'SALE_CREATE',
        'SALE_VOID',
        'SALE_REFUND',
        'EXPENSE_VIEW',
        'EXPENSE_MANAGE',
        'PAYMENT_VIEW',
        'PAYMENT_CREATE',
        'NOTIFICATION_VIEW',
        'NOTIFICATION_MANAGE',
        'REPORT_VIEW',
    ];

    /**
     * Seed the 4 core StoreFlow roles idempotently.
     */
    public function run(): void
    {
        $roles = [
            [
                'name' => Role::OWNER,
                'label' => 'Owner',
                'description' => 'Full administrative control over the business, branches, users, inventory, sales, and financial reports.',
                'permissions' => self::PERMISSIONS,
            ],
            [
                'name' => Role::MANAGER,
                'label' => 'Manager',
                'description' => 'Manages daily store operations, inventory, purchasing, sales, expenses, and reports without business or user admin.',
                'permissions' => [
                    'DASHBOARD_VIEW',
                    'CATEGORY_VIEW',
                    'CATEGORY_MANAGE',
                    'SUPPLIER_VIEW',
                    'SUPPLIER_MANAGE',
                    'PRODUCT_VIEW',
                    'PRODUCT_MANAGE',
                    'STOCK_VIEW',
                    'STOCK_ADJUST',
                    'PURCHASE_VIEW',
                    'PURCHASE_CREATE',
                    'PURCHASE_VOID',
                    'CUSTOMER_VIEW',
                    'CUSTOMER_MANAGE',
                    'SALE_VIEW',
                    'SALE_CREATE',
                    'SALE_VOID',
                    'SALE_REFUND',
                    'EXPENSE_VIEW',
                    'EXPENSE_MANAGE',
                    'PAYMENT_VIEW',
                    'PAYMENT_CREATE',
                    'NOTIFICATION_VIEW',
                    'NOTIFICATION_MANAGE',
                    'REPORT_VIEW',
                ],
            ],
            [
                'name' => Role::CASHIER,
                'label' => 'Cashier',
                'description' => 'Processes front-desk sales, manages customers, records payments, and views products and alerts.',
                'permissions' => [
                    'DASHBOARD_VIEW',
                    'CATEGORY_VIEW',
                    'PRODUCT_VIEW',
                    'CUSTOMER_VIEW',
                    'CUSTOMER_MANAGE',
                    'SALE_VIEW',
                    'SALE_CREATE',
                    'PAYMENT_VIEW',
                    'PAYMENT_CREATE',
                    'NOTIFICATION_VIEW',
                ],
            ],
            [
                'name' => Role::STOREKEEPER,
                'label' => 'Storekeeper',
                'description' => 'Handles catalog items, suppliers, stock receiving, inventory adjustments, and low-stock notifications.',
                'permissions' => [
                    'DASHBOARD_VIEW',
                    'CATEGORY_VIEW',
                    'CATEGORY_MANAGE',
                    'SUPPLIER_VIEW',
                    'SUPPLIER_MANAGE',
                    'PRODUCT_VIEW',
                    'PRODUCT_MANAGE',
                    'STOCK_VIEW',
                    'STOCK_ADJUST',
                    'PURCHASE_VIEW',
                    'PURCHASE_CREATE',
                    'NOTIFICATION_VIEW',
                    'NOTIFICATION_MANAGE',
                ],
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['name' => $role['name']],
                [
                    'label' => $role['label'],
                    'description' => $role['description'],
                    'permissions' => $role['permissions'],
                ]
            );
        }
    }
}
