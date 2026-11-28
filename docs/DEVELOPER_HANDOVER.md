# Society Management Platform (SMP) — Developer Handover Guide

**Project:** Society Management Platform (`smp`)  
**Stack:** Laravel 13 · PHP 8.3 · MySQL · Blade + CoreUI · Spatie Permission · nwidart Modules  
**Default branch:** `main` (synced with `origin/main`)  
**Document purpose:** Reference for the developer taking over this project  
**Last verified:** 28 Nov 2026 — smoke tests passed; Finance create/API 500s fixed  

---

## 1. What this project is

SMP is a web app for managing a residential society:

- Blocks, flats, flat types, flat documents  
- Residents / owners and users  
- Maintenance billing & payments (with penalties / prepaid logic)  
- Expenses & expense categories  
- Complaints  
- Name-transfer bills (ownership transfer fees)  
- Reports (maintenance / expense / summary exports)  
- Settings, society config, DB backup, global import/export  
- Roles & permissions (Spatie) managed from Settings  

Primary UI is **server-rendered Blade** with jQuery/AJAX, DataTables, toastr, SweetAlert2, Select2, Flatpickr.  
Assets live mainly under `public/` (not a heavy Vite SPA for the admin UI).

---

## 2. Quick start (Laragon / local)

### Requirements

| Tool | Version / note |
|------|----------------|
| PHP | ^8.3 |
| Composer | 2.x |
| MySQL | Local (Laragon OK) |
| Node.js / npm | For optional Vite build |
| Web server | Laragon Apache/Nginx **or** `php artisan serve` |

### Setup steps

```bash
cd c:\laragon\www\smp

composer install
copy .env.example .env   # if .env missing
php artisan key:generate

# Edit .env — point DB to local MySQL, e.g.:
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=smp
# DB_USERNAME=root
# DB_PASSWORD=<your local password>

php artisan migrate
php artisan db:seed          # runs CleanSocietySeeder (demo data)

npm install
npm run build                # optional if you use Vite assets

php artisan serve            # http://127.0.0.1:8000
# or use Laragon vhost for this folder
```

### Useful commands

```bash
php artisan test             # PHPUnit (14 tests)
composer run dev             # serve + queue + logs + vite (concurrently)
php artisan permission:cache-reset   # after permission/role changes if cache stale
php artisan config:clear
php artisan route:list
```

---

## 3. Login / demo accounts

Seeded by `database/seeders/CleanSocietySeeder.php` (password for demo users: **`123456`**):

| Email | Role | Purpose |
|-------|------|---------|
| `admin@gmail.com` | Admin | Full access |
| `secretary@gmail.com` | Secretary | Society ops |
| `arpit@gmail.com` etc. | Owner | Resident / owner demos |

Also see `.env`:

- `ADMIN_EMAIL` / `ADMIN_PASSWORD` — used where admin bootstrap is configured  

> **Do not commit real production secrets.** Keep production credentials out of git.

---

## 4. Repository & folder map

```
smp/
├── app/
│   ├── DataTables/          # Yajra DataTables classes
│   ├── Exports/ · Imports/  # Excel import/export
│   ├── Helpers/             # ActivityHelper, CurrencyHelper
│   ├── Http/Controllers/    # Main feature controllers
│   ├── Http/Requests/       # Form requests (validation)
│   ├── Models/              # Eloquent models
│   └── Providers/
├── bootstrap/app.php        # Middleware aliases (Spatie permission/role)
├── config/
│   ├── permissions.php      # Permission list by module (source of truth for UI)
│   ├── permission.php       # Spatie package config
│   └── …
├── database/
│   ├── migrations/
│   └── seeders/
│       ├── DatabaseSeeder.php          → calls CleanSocietySeeder
│       ├── CleanSocietySeeder.php      → demo society data
│       ├── RolesAndPermissionsSeeder.php
│       └── SettingSeeder.php
├── Modules/
│   └── Finance/             # nwidart module (scaffold / practice)
├── modules_statuses.json    # Auth + Finance enabled
├── public/
│   ├── css/ · js/           # Main UI assets (script.js = large shared JS)
│   └── vendors/             # CoreUI / Simplebar etc.
├── resources/views/         # Blade templates
├── routes/web.php           # All main app routes (permission-gated)
└── docs/DEVELOPER_HANDOVER.md   # This file
```

### Important front-end files

| File | Role |
|------|------|
| `resources/views/components/layout.blade.php` | Main layout (CSS/JS includes) |
| `resources/views/components/sidebar.blade.php` | Menu (permission-aware) |
| `public/js/script.js` | Shared CRUD AJAX, toastr, SweetAlert, maintenance month validation, roles UI helpers |
| `resources/views/settings/index.blade.php` | Settings hub + **Role settings** tab (`#role-settings`) |

---

## 5. Feature modules (functional map)

All main routes are in `routes/web.php`, wrapped in `auth` + Spatie `permission:*`.

| Area | Routes prefix | Controller | Permission gate (view) |
|------|---------------|------------|-------------------------|
| Dashboard | `/`, `/dashboard` | `DashboardController` | `dashboard_view` |
| Users | `/users` | `UserController` | `user_view` |
| Blocks | `/blocks` | `BlockController` | `block_view` |
| Flats | `/flats` | `FlatController` | `flat_view` |
| Flat types | `/flat-types` | `FlatTypeController` | `flat_type_view` |
| Flat documents | `/flat-documents` | `FlatDocumentController` | `flat_document_view` |
| Residents | `/residents` | `ResidentController` | `resident_view` |
| Complaints | `/complains` | `ComplainController` | `complain_view` |
| Expenses | `/expenses` | `ExpenseController` | `expense_view` |
| Expense categories | `/expense-categories` | `ExpenseCategoryController` | `expense_category_view` |
| Maintenance bills | `/maintenance-bills` | `MaintenanceBillController` | `maintenance_bill_view` |
| Name transfer bills | `/name-transfer-bills` | `NameTransferBillController` | `name_transfer_bill_view` |
| Reports | `/reports/maintenance` | `ReportController` | `setting_view` |
| Settings | `/settings` | `SettingController` | `setting_view` |
| Roles CRUD | `/roles` (store/edit/update/destroy) | `RoleAndPermissionController` | `setting_edit` |
| Finance (module) | `/finances` | `Modules\Finance\…\FinanceController` | `auth` + `verified` |

### Helper AJAX endpoints (residents permission)

- `GET /api/flats-by-block/{block_id}`  
- `GET /api/flat-owner/{flat_id}`  
- `GET /api/flat-users/{flat_id}`  

### Flat ownership transfer

- `GET/POST /flats/{flat}/transfer` — transfer flow  
- `POST /flats/{flat}/pay-pending-dues` — clear dues as part of transfer  

---

## 6. Auth, roles & permissions

### Packages / middleware

- **Spatie Laravel Permission** (`spatie/laravel-permission`)  
- Aliases in `bootstrap/app.php`: `role`, `permission`, `role_or_permission`  
- Route groups use `middleware('permission:…')`  

### Where permissions are defined

1. **`config/permissions.php`** — modules → permission names (used by settings UI / `Setting::allPermissions()`)  
2. **`RolesAndPermissionsSeeder`** — seeds DB permissions + assigns Admin/Secretary/etc.  

### Roles UI (important)

- Roles are managed inside **Settings → Role settings** (`/settings#role-settings`), not a standalone roles index.  
- **Create role:** name only → then select role and assign permissions.  
- **Update:** `RoleAndPermissionController@update` uses `$role->syncPermissions(...)`.  
- Feedback: **toastr** for success/error; **SweetAlert2** for delete confirm.  
- Requires `setting_edit` permission.  

### Adding a new permission (checklist)

1. Add name under the right module in `config/permissions.php`  
2. Add / update seeder (or create permission in DB)  
3. Protect routes with `permission:your_permission`  
4. Hide/show sidebar / buttons with `@can` / `$user->can(...)`  
5. Assign permission to roles via Settings UI or seeder  
6. Run `php artisan permission:cache-reset` if needed  

---

## 7. Key business flows

### Maintenance payments

- List / create / details / invoice PDF / status update / delete  
- Create form: `resources/views/maintenance_bills/create.blade.php`  
- Client validation: `validatePaymentMonthSelection` in `public/js/script.js`  
  - Uses `nextBilledDates` from the server  
  - Shows **immediate** error (toastr + inline) when selecting an already-paid month (not only on submit)  
- Penalty settings come from Settings / bill create data attributes  

### Name transfer

- Bills listed under Name Transfer Bills  
- Approve / update status / delete endpoints on `NameTransferBillController`  
- Linked with flat transfer workflow  

### Settings & backups

- Society settings key/value (`Setting` model, cached forever as `global_settings`)  
- After saving settings, cache is cleared via `Setting::clearCache()`  
- Database backup download  
- Global / master Excel import–export (`GlobalImportExportController`)  
- Property types CRUD from settings  

### Residents import/export

- Template download, preview, process import  
- Export endpoint on residents  

---

## 8. Finance module (`Modules/Finance`)

Practice / scaffold module via **nwidart/laravel-modules**.

| Item | Status |
|------|--------|
| Module enabled | `modules_statuses.json` → `"Finance": true` |
| Web resource | `/finances` (index/create/show/edit views exist) |
| API | `/api/v1/finances` under module `routes/api.php` |
| API auth | `auth:web` (**not** Sanctum — Sanctum is **not** installed) |
| Business logic | **Not implemented** — controller methods are stubs; store/update/destroy empty |
| Views | Scaffold pages only (“Hello World” style) |

**Recent fix (handover):** missing `create`/`show`/`edit` views caused 500; Sanctum middleware caused `Auth guard [sanctum] is not defined`. Both resolved so pages/API no longer crash.

**Next developer:** either build real Finance features here, or disable the module in `modules_statuses.json` if unused.

Autoload for Finance is registered in root `composer.json` (`Modules\\Finance\\`).

---

## 9. Models (domain)

| Model | Responsibility |
|-------|----------------|
| `User` | Auth user; Spatie roles |
| `Block` | Building / wing |
| `Flat` | Unit; ownership / transfer |
| `FlatType` | Unit category / rates context |
| `FlatDocument` | Uploaded docs per flat |
| `Resident` | Resident linkage to flat/user |
| `Maintenance` / `MaintenanceBill` / `PrepaidMaintenance` | Billing & payments |
| `Expense` / `ExpenseCategory` | Society expenses |
| `Complain` | Complaints |
| `NameTransferBill` | Transfer fee bills |
| `Setting` | Key/value society config + cache |
| `PropertyType` | Property type master |

---

## 10. UI / UX conventions

- Layout: CoreUI-based admin shell  
- Lists: often **Yajra DataTables** + action Blade partials (`*/action.blade.php`)  
- Create/edit: mix of full pages and AJAX modals (users especially)  
- Notifications: **toastr** (success/error)  
- Destructive confirm: **SweetAlert2**  
- Dates: **Flatpickr**  
- Selects: **Select2**  
- Uploads: Dropify where used  

When changing list/CRUD behaviour, check both the controller **and** `public/js/script.js`.

---

## 11. Database & seeders

- Local DB name commonly: **`smp`** (MySQL)  
- Migrations: ~35 (run `php artisan migrate:status`)  
- `php artisan db:seed` → **`CleanSocietySeeder`**  
  - Truncates core society tables then reseeds demo users/blocks/flats/residents  
  - **Destructive on those tables** — do not run on production casually  

Seed order inside CleanSociety:

1. `SettingSeeder`  
2. `RolesAndPermissionsSeeder`  
3. Demo users / blocks / flats / residents / sample bills  

---

## 12. Testing & health (as of handover)

| Check | Result |
|-------|--------|
| PHPUnit (`php artisan test`) | 14 passed |
| App smoke (auth pages, CRUD shells, Finance, DB) | All critical routes load without 500 |
| Finance create / show / edit / API | Fixed (no longer 500) |

Suggested smoke after deploy:

1. Login as Admin  
2. Open Dashboard, Users, Flats, Residents, Maintenance create, Settings → Roles  
3. Hit `/finances` and `/finances/create`  
4. Run `php artisan test`  

---

## 13. Known limitations / follow-ups

1. **Finance module is scaffold only** — no real CRUD/business logic.  
2. **Laravel Sanctum is not installed** — do not use `auth:sanctum` until Sanctum is added and configured. Finance API uses `auth:web`.  
3. **`package.json` includes React/Vite** — admin app itself is Blade-first; treat React as optional / future unless you find active entrypoints in use.  
4. Main app `bootstrap/app.php` registers **web** routes; Finance API is loaded by the **module** `RouteServiceProvider`.  
5. Some older role permission names exist (`view roles` vs `role_view`) — both appear in config/seeder; keep them in sync when cleaning up.  
6. Large shared JS file (`public/js/script.js`) — prefer small, careful edits; regression-test maintenance month validation and role settings after changes.  

---

## 14. Git notes

- Working branch for handover: **`main`**  
- Recent related work included PR merge for modules practise (`48-modules-practise` → main).  
- Prefer feature branches + PR into `main`.  
- Do not force-push `main`.  

---

## 15. Package reference

| Package | Use |
|---------|-----|
| `laravel/framework` ^13 | App framework |
| `spatie/laravel-permission` | Roles & permissions |
| `nwidart/laravel-modules` | Modular Finance (and future modules) |
| `yajra/laravel-datatables` | Server-side tables |
| `maatwebsite/excel` | Import/export |
| `barryvdh/laravel-dompdf` | Invoice / PDF |
| `ifsnop/mysqldump-php` | DB backup helper |
| `barryvdh/laravel-debugbar` | Local debugging |

---

## 16. Handover checklist for the next developer

- [ ] Clone / pull `main`, copy `.env`, set DB, `composer install`  
- [ ] `php artisan migrate` + (optional) `db:seed` on a **dev** database  
- [ ] Login as `admin@gmail.com` / `123456`  
- [ ] Walk sidebar modules once  
- [ ] Read `routes/web.php` + `config/permissions.php`  
- [ ] Skim `public/js/script.js` (maintenance + roles sections)  
- [ ] Decide fate of **Finance** module (build vs disable)  
- [ ] Confirm mail, queue, and backup paths for the target environment  
- [ ] Ask for production `.env`, server access, and DB dump from ops (not stored in this repo)  

---

## 17. Contact / ownership

Handed over for continued development and maintenance.  

If something in this doc disagrees with the code, **trust the code** and update this file.

**Primary references while coding:**

1. `routes/web.php`  
2. `config/permissions.php`  
3. Feature controller under `app/Http/Controllers/`  
4. Matching views under `resources/views/`  
5. Shared behaviour in `public/js/script.js`  

---

*End of developer handover document.*
