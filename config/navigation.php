<?php

return [
    /*
    |--------------------------------------------------------------------------
    | StoreFlow Sidebar Navigation
    |--------------------------------------------------------------------------
    |
    | Each item MUST reference a canonical uppercase permission key defined in
    | Database\Seeders\RoleSeeder::PERMISSIONS. Routes that have not been
    | registered yet gracefully render as disabled "Soon" entries so parallel
    | feature branches never break the shared layout shell.
    |
    */
    'sections' => [
        [
            'label' => 'Overview',
            'items' => [
                [
                    'label' => 'Dashboard',
                    'route' => 'dashboard',
                    'match' => 'dashboard',
                    'permission' => 'DASHBOARD_VIEW',
                    'icon' => 'home',
                ],
            ],
        ],
        [
            'label' => 'Sales & Customers',
            'items' => [
                [
                    'label' => 'Point of Sale',
                    'route' => 'pos.index',
                    'match' => 'pos.*',
                    'permission' => 'SALE_CREATE',
                    'icon' => 'pos',
                ],
                [
                    'label' => 'Sales History',
                    'route' => 'sales.index',
                    'match' => 'sales.*',
                    'permission' => 'SALE_VIEW',
                    'icon' => 'receipt',
                ],
                [
                    'label' => 'Customers',
                    'route' => 'customers.index',
                    'match' => 'customers.*',
                    'permission' => 'CUSTOMER_VIEW',
                    'icon' => 'users',
                ],
                [
                    'label' => 'Payments',
                    'route' => 'payments.index',
                    'match' => 'payments.*',
                    'permission' => 'PAYMENT_VIEW',
                    'icon' => 'credit-card',
                ],
            ],
        ],
        [
            'label' => 'Inventory & Purchasing',
            'items' => [
                [
                    'label' => 'Products',
                    'route' => 'products.index',
                    'match' => 'products.*',
                    'permission' => 'PRODUCT_VIEW',
                    'icon' => 'cube',
                ],
                [
                    'label' => 'Categories',
                    'route' => 'categories.index',
                    'match' => 'categories.*',
                    'permission' => 'CATEGORY_VIEW',
                    'icon' => 'tag',
                ],
                [
                    'label' => 'Suppliers',
                    'route' => 'suppliers.index',
                    'match' => 'suppliers.*',
                    'permission' => 'SUPPLIER_VIEW',
                    'icon' => 'truck',
                ],
                [
                    'label' => 'Purchases',
                    'route' => 'purchases.index',
                    'match' => 'purchases.*',
                    'permission' => 'PURCHASE_VIEW',
                    'icon' => 'shopping-bag',
                ],
                [
                    'label' => 'Stock Movements',
                    'route' => 'stock-movements.index',
                    'match' => 'stock-movements.*',
                    'permission' => 'STOCK_VIEW',
                    'icon' => 'arrows-up-down',
                ],
            ],
        ],
        [
            'label' => 'Finance & Alerts',
            'items' => [
                [
                    'label' => 'Expenses',
                    'route' => 'expenses.index',
                    'match' => 'expenses.*',
                    'permission' => 'EXPENSE_VIEW',
                    'icon' => 'banknotes',
                ],
                [
                    'label' => 'Reports',
                    'route' => 'reports.index',
                    'match' => 'reports.*',
                    'permission' => 'REPORT_VIEW',
                    'icon' => 'chart-bar',
                ],
                [
                    'label' => 'Alerts',
                    'route' => 'notifications.index',
                    'match' => 'notifications.*',
                    'permission' => 'NOTIFICATION_VIEW',
                    'icon' => 'bell',
                ],
            ],
        ],
        [
            'label' => 'Administration',
            'items' => [
                [
                    'label' => 'Branches',
                    'route' => 'branches.index',
                    'match' => 'branches.*',
                    'permission' => 'BRANCH_MANAGE',
                    'icon' => 'building-storefront',
                ],
                [
                    'label' => 'Staff & Roles',
                    'route' => 'users.index',
                    'match' => 'users.*',
                    'permission' => 'USER_MANAGE',
                    'icon' => 'user-group',
                ],
                [
                    'label' => 'Business Settings',
                    'route' => 'settings.business',
                    'match' => 'settings.*',
                    'permission' => 'BUSINESS_MANAGE',
                    'icon' => 'cog',
                ],
            ],
        ],
    ],
];
