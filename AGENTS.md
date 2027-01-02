# StoreFlow — AI & Team Coding Rules

**Every AI coding assistant and team member MUST follow this file.** No exceptions.

---

## 1. Start-of-Task Protocol (Jira Card First)

Before writing or editing **any** file:

1. **Require the Jira card key and exact title** (e.g., `SFLOW-12: Tenant isolation helper (business_id) & seed 4 roles`).
   - If the user did **not** provide the `SFLOW-XX` card key and title, **stop and ask for it first**. Do not start coding without a card.
2. **Strict Single-Card Scope Lock:**
   - Only create or edit files strictly required to finish that **one** card.
   - Do **not** build future cards, add "helpful" extra features, refactor unrelated code, reformat untouched files, or modify `.env` / `.editorconfig`.
   - Note any follow-up ideas briefly at the end as out-of-scope items for their own cards.
3. **List planned files first:** Before editing, check the current repo state and keep changes minimal and transparent.

### Copy-Paste Prompt Template for Students

```text
Jira Card: SFLOW-XX — <Exact Jira card title>
Acceptance Criteria / Notes: <paste from Jira, or "none">
Read AGENTS.md and all required files listed in Section 2 first.
Stay strictly scoped to SFLOW-XX only; do not touch unrelated files or future cards.
```

---

## 2. Mandatory Read-First Checklist

Read these files (as relevant to the card) **before** generating code so you never guess column names, duplicate helpers, or invent dependencies:

1. `AGENTS.md` (this file)
2. Run `git status` and `git branch -a` (confirm you are on a `SFLOW-XX` branch off updated `main`)
3. `composer.json` & `package.json` (verify exact installed packages — do **not** add packages unless required by the card)
4. `bootstrap/app.php` & `routes/web.php` (registered middleware aliases and existing routes)
5. `app/Models/` & `app/Models/Concerns/BelongsToBusiness.php` (existing models & tenant trait — do **not** duplicate)
6. `database/seeders/RoleSeeder.php` (canonical 4 role names and 28 permission keys)
7. Relevant migration files in `database/migrations/2027_01_01_*.php` (verify exact column names, FKs, nullability, and unique constraints before writing models, queries, or validation)

---

## 3. Git Branching, Commits, PRs & Jira Automation

- **Never** commit or push directly to `main`.
- Always branch off an updated `main`:
  ```bash
  git switch main && git pull origin main
  git switch -c feat/SFLOW-XX-short-slug
  ```
- **Branch naming** (must include uppercase `SFLOW-XX`): `feat/SFLOW-XX-short-slug`, `fix/SFLOW-XX-short-slug`, or `chore/SFLOW-XX-short-slug`.
- **Commit & PR title** (must include uppercase `SFLOW-XX`): `feat(SFLOW-XX): short description` (PR targets `main`).
- **Jira Board Automation rules (do not fight them):**
  - **`To Do` → `In Progress` is MANUAL.** Each student moves their own card to `In Progress` when starting work.
  - **PR opened** (when card is `In Progress`) → auto-moves to **`In Review`**.
  - **PR merged** (from `In Progress` or `In Review`) → auto-moves to **`Done`**.
  - **PR closed without merge** (from `In Review`) → auto-moves back to **`In Progress`**.
  - Deleting the branch after merge does **not** change card status.
- AI assistants must **not** run `git commit`, `git push`, or `git merge` unless the user explicitly asks/approves.
- After PR merge and remote branch deletion: `git switch main && git pull origin main && git branch -d <branch> && git fetch --prune`.

---

## 4. Stack & Environment Rules

- **Backend:** PHP `^8.2` (deployment target `ifnotus.space`, PHP `8.3+`), **Laravel `12`**, Blade templates.
- **Frontend:** Tailwind CSS `4`, Vite `7`. **Use `pnpm` — never `npm` or `yarn`.**
- **Database:** MySQL `8.4` (`storeflow_db`, defaults in `.env.example`).
- **Testing:** PHPUnit (`phpunit.xml`, SQLite `:memory:` by default).
- **Formatting:** Match existing Laravel style (4 spaces in PHP files, LF line endings). Do **not** alter `.editorconfig`.
- **Never commit:** `.env`, `vendor/`, `node_modules/`, or `storage/` runtime artifacts.

---

## 5. Non-Negotiable Architecture & Security Rules

1. **Multi-Tenancy (`BelongsToBusiness`):**
   - Every tenant-owned model (every domain table with `business_id`) **MUST** `use App\Models\Concerns\BelongsToBusiness;`.
   - Do **NOT** apply `BelongsToBusiness` to `Business`, `Role`, or `User` (`User` is queried during auth before login).
   - **Never** trust `business_id` from request bodies, hidden inputs, or URL/query parameters. `BelongsToBusiness` auto-scopes reads by `Auth::user()->business_id`, fails closed on unauthenticated HTTP requests or `null` `business_id`, forces `business_id` on `creating`, and blocks cross-tenant reassignment on `updating`.
   - Do **not** call `withoutBusinessScope()`, `forBusiness()`, or raw `DB::table()` on tenant data inside web controllers unless strictly justified (e.g., auth, seeding, explicit system admin tasks).
   - Keep `business_id`, `role_id`, and `branch_id` **out of `User::$fillable`** so mass assignment cannot switch tenants or escalate privileges. Assign them explicitly in server-side code.
2. **Roles & Permissions:**
   - Canonical 4 roles seeded by `database/seeders/RoleSeeder.php`: `owner`, `manager`, `cashier`, `storekeeper` (use `Role::OWNER`, `Role::MANAGER`, `Role::CASHIER`, `Role::STOREKEEPER`).
   - Protect routes/controller actions with `CheckPermission` once implemented (see Section 7 for current status).
   - Use **only** the canonical uppercase permission keys defined in `RoleSeeder::PERMISSIONS`:
     - Core: `DASHBOARD_VIEW`, `BUSINESS_MANAGE`, `BRANCH_MANAGE`, `USER_MANAGE`, `REPORT_VIEW`
     - Catalog/Stock: `CATEGORY_VIEW`, `CATEGORY_MANAGE`, `SUPPLIER_VIEW`, `SUPPLIER_MANAGE`, `PRODUCT_VIEW`, `PRODUCT_MANAGE`, `STOCK_VIEW`, `STOCK_ADJUST`
     - Purchases: `PURCHASE_VIEW`, `PURCHASE_CREATE`, `PURCHASE_VOID`
     - Sales/Customers: `CUSTOMER_VIEW`, `CUSTOMER_MANAGE`, `SALE_VIEW`, `SALE_CREATE`, `SALE_VOID`, `SALE_REFUND`
     - Finance/Alerts: `EXPENSE_VIEW`, `EXPENSE_MANAGE`, `PAYMENT_VIEW`, `PAYMENT_CREATE`, `NOTIFICATION_VIEW`, `NOTIFICATION_MANAGE`
   - Do **not** invent new permission strings (e.g., `edit_products` or `sales.create`) without updating `RoleSeeder.php` and this file.
3. **Database Transactions:**
   - Any operation writing multiple tables (sales, purchases/receiving, stock adjustments, payments, refunds, voids) **MUST** run inside `DB::transaction(function () { ... })`.
4. **Historical Cost Snapshots:**
   - `sale_items.unit_cost_snapshot` **MUST** copy `products.cost_price` at sale time so later product price edits never alter historical Profit & Loss reports.
5. **Stock Integrity:**
   - **Never** let `products.quantity` drop below `0` (use `lockForUpdate()` inside the transaction when decrementing).
   - Record **every** stock change in `stock_movements` (`movement_type`, signed `quantity_change`, `quantity_before`, `quantity_after`, `reference_type`, `reference_id`).
6. **Currency & Money:**
   - Default currency is `GHS`; money columns are `decimal(12, 2)`. Avoid floating-point drift on totals.
7. **Low-Stock Notifications:**
   - `notifications` uses `type = 'low_stock'` and `status` in `UNREAD`, `READ`, `RESOLVED`. Deduplicate using the `(business_id, product_id, type, status)` index.
8. **Migrations:**
   - **Never** edit already-merged migrations (`2027_01_01_000001`–`000016` or Laravel's `0001_01_01_*`). Always create a new timestamped migration for schema changes.

---

## 6. Core 16-Table Schema Quick-Reference

Always confirm exact columns in the matching file under `database/migrations/` before coding:

| Table | Purpose / Key Notes |
| :--- | :--- |
| `businesses` | Tenant root (`slug` unique, `currency` default `GHS`, `is_active`) |
| `roles` | Global 4 roles (`name` unique: `owner`, `manager`, `cashier`, `storekeeper`, JSON `permissions`) |
| `branches` | Tenant branches (`business_id`, unique `business_id+code`, `is_main`, `is_active`) |
| `users` *(altered)* | Nullable `business_id`, `role_id`, `branch_id`, `phone`, `is_active` |
| `categories` | Tenant categories (unique `business_id+name` and `business_id+slug`) |
| `suppliers` | Tenant suppliers (`business_id`, contact fields, `notes`, `is_active`) |
| `products` | Tenant products (unique `business_id+sku`, unsigned `quantity`/`reorder_level`, `decimal(12,2)` prices) |
| `customers` | Tenant customers (`business_id`, indexed by name & phone) |
| `purchases` | Stock receiving headers (unique `business_id+reference_number`) |
| `purchase_items` | Receiving line items (`product_id` `restrictOnDelete`, `quantity`, `unit_cost`, `line_total`) |
| `sales` | Sale/POS headers (unique `business_id+receipt_number`, `status`, `payment_status`) |
| `sale_items` | Sale line items (`product_id` `restrictOnDelete`, `unit_price`, **`unit_cost_snapshot`**, `line_total`) |
| `stock_movements` | Immutable stock ledger (signed `quantity_change`, unsigned before/after, polymorphic ref) |
| `expenses` | Business expenses (`category`, `title`, `amount`, `payment_method`, `expense_date`) |
| `payments` | Cash/MoMo/card/bank payments (`direction`: `in`/`out`, nullable `sale_id`/`purchase_id`) |
| `notifications` | Alerts (`type`: `low_stock`, `status`: `UNREAD`/`READ`/`RESOLVED`) |

---

## 7. Current Implementation Status *(update on each PR)*

- **Implemented:**
  - `SFLOW-36` — Laravel 12 base project setup
  - `SFLOW-11` — `.env.example` MySQL defaults + 16-table core schema migrations (`database/migrations/2027_01_01_000001`–`000016`)
  - `SFLOW-12` — `App\Models\Concerns\BelongsToBusiness`, `App\Models\Business`, `App\Models\Role`, `User` tenant fields/relations/`hasPermission()`, `Database\Seeders\RoleSeeder` (wired into `DatabaseSeeder`), and `tests/Feature/TenantIsolationAndRolesTest.php`
  - `SFLOW-13` — Responsive Blade app layout shell (`<x-layouts.app>`), role-aware `<x-sidebar>`, `<x-nav-icon>`, `<x-flash-messages>`, canonical `config/navigation.php`, vanilla JS drawer/menu interactions in `resources/js/app.js`, and `tests/Feature/AppLayoutSidebarTest.php`
  - `SFLOW-14` — `App\Models\Branch` (`BelongsToBusiness`), `Business::branches()`/`User::branch()`, `App\Http\Controllers\Auth\RegisteredBusinessController`, `<x-layouts.guest>`, `GET`/`POST /register` (`resources/views/auth/register.blade.php`), and `tests/Feature/BusinessRegistrationTest.php`
  - `SFLOW-15` — `AuthenticatedSessionController`, login/logout routes and views, authenticated dashboard, login throttling, session regeneration/invalidation, and authentication feature tests.
  - `SFLOW-16` — `CheckPermission` middleware (`permission` alias), `USER_MANAGE`-protected staff account routes, tenant-scoped staff CRUD/status management, and `StaffManagementTest` coverage.
  - `SFLOW-17` — Tenant-scoped `Category` model, `CATEGORY_VIEW`/`CATEGORY_MANAGE`-protected category CRUD routes, category forms/list, per-business name uniqueness and slug generation, and `CategoryManagementTest` coverage.
  - `SFLOW-18` — Tenant-scoped `Product` model and `PRODUCT_VIEW`/`PRODUCT_MANAGE`-protected product CRUD, business-scoped normalized SKU validation, category assignment, reorder levels, and history-safe deletion; stock quantity remains managed by stock workflows. Covered by `ProductManagementTest`.
  - `SFLOW-22` — Tenant-scoped `Supplier` model, `SUPPLIER_VIEW`/`SUPPLIER_MANAGE`-protected supplier directory CRUD, contact details and active status, and deletion protection for suppliers referenced by products or purchases. Covered by `SupplierManagementTest`.
  - `SFLOW-23` — Tenant-scoped `Purchase`, `PurchaseItem`, and `StockMovement` models; `PURCHASE_VIEW`/`PURCHASE_CREATE`-protected receipt history and receiving routes; atomic stock receipt, purchase line totals, product cost update, and purchase-linked stock movement ledger. Covered by `PurchaseReceivingTest`.
- **Not Yet Implemented (do NOT assume these exist):**
  - Domain models (`Customer`, `Sale`, `SaleItem`, `Expense`, `Payment`, `Notification`)
  - Feature controllers, named routes (sidebar items render disabled `"Soon"` states until routes exist), and module Blade pages

---

## 8. Before Handing Off Work

1. Run `php artisan test` (and `php artisan db:seed --class=RoleSeeder` twice if touching seeders).
2. Run `vendor/bin/pint --test` on modified PHP files (fix only files you touched).
3. Update Section 7 of `AGENTS.md` when completing a foundational card (keep edits concise).
4. Report clearly: **files created/changed**, **verification commands & results**, and **out-of-scope follow-ups** left for future cards.
