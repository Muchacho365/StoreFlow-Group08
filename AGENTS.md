# StoreFlow — AI & Team Coding Rules (Laravel Edition)

- Stack: PHP 8.2+, Laravel 11/12, Blade Templates, Tailwind CSS, Vite (`pnpm`), MySQL/MariaDB.
- Multi-tenancy rule: ALWAYS scope tenant-owned models with the `BelongsToBusiness` trait using
  `auth()->user()->business_id` — NEVER trust `business_id` from request inputs or URL parameters.
- Security: Protect every route/controller action with `CheckPermission` (`hasPermission($user-
    > role, 'PERMISSION_NAME')`).
- Transactions: Any operation changing multiple tables (sales, stock receiving, adjustments)
  MUST run inside `DB::transaction(function () { ... })` so errors roll back cleanly.
- Costs: `sale_items` must store `unit_cost_snapshot` at sale time so later price edits never
  alter historical Profit & Loss reports.
- Stock: Never let `products.quantity` drop below `0`. Log every stock change in
  `stock_movements`.
