<div align="center">

# EASYPOS

## Multi-Branch Point of Sale, Kitchen Display & Back-Office Platform

[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com)
[![Livewire](https://img.shields.io/badge/Livewire-3.x-4E56A6?style=flat-square&logo=livewire&logoColor=white)](https://livewire.laravel.com)
[![Filament](https://img.shields.io/badge/Filament-4.x-F59E0B?style=flat-square&logo=filament&logoColor=white)](https://filamentphp.com)
[![TailwindCSS](https://img.shields.io/badge/TailwindCSS-v4-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=flat-square&logo=php&logoColor=white)](https://php.net)
[![PHPUnit](https://img.shields.io/badge/PHPUnit-11.5-10b981?style=flat-square&logo=checkmarx&logoColor=white)](tests/)
[![BIR Compliance](https://img.shields.io/badge/BIR%20Tax-RR%2016--2005%20Compliant-0284c7?style=flat-square)](https://www.bir.gov.ph)
[![License](https://img.shields.io/badge/License-MIT-64748b?style=flat-square)](LICENSE)

<br/>

A domain-driven point-of-sale, kitchen display, and multi-branch back-office platform built with Laravel 12, Livewire 3, and Filament 4.<br/>
Designed for multi-branch food and retail operations with strict server-side tenancy, RBAC, and BIR-compliant tax reporting.

[**Quick Start**](#quick-start) ·
[**System Capabilities**](#system-capabilities) ·
[**Architecture**](#architecture--data-flow) ·
[**Station Routing**](#station-routing--rbac) ·
[**Credentials**](#seeded-credentials-local--testing) ·
[**Testing**](#automated-testing--quality-tools)

</div>

---

<details>
<summary><b>Table of Contents</b></summary>

<br/>

- [System Capabilities](#system-capabilities)
- [Quick Start](#quick-start)
  - [Prerequisites](#prerequisites)
  - [Local Setup](#local-setup)
  - [Production Bootstrap](#production-bootstrap)
- [Seeded Credentials (Local & Testing)](#seeded-credentials-local--testing)
- [Architecture & Data Flow](#architecture--data-flow)
- [Station Routing & RBAC](#station-routing--rbac)
- [Automated Testing & Quality Tools](#automated-testing--quality-tools)
- [Repository Structure](#repository-structure)
- [Thermal & Print Specifications](#thermal--print-specifications)
- [Additional Documentation](#additional-documentation)
- [License](#license)

</details>

---

## System Capabilities

<table width="100%">
  <thead>
    <tr>
      <th width="33%" align="left">Point of Sale (POS)</th>
      <th width="33%" align="left">Kitchen Display System (KDS)</th>
      <th width="33%" align="left">Sales Intelligence & BIR Tax</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td valign="top">
        <ul>
          <li><b>Live Cart & Checkout</b>: Server-validated pricing, totals, discounts, and portion stock.</li>
          <li><b>Multiple Payment Methods</b>: Cash, Credit/Debit, and QR Ph transfers.</li>
          <li><b>Manager Void Gate</b>: Transactional order voiding with manager PIN authorization and restock.</li>
          <li><b>80mm Receipts</b>: BIR-compliant thermal receipt layout.</li>
        </ul>
      </td>
      <td valign="top">
        <ul>
          <li><b>Sequential Queue</b>: Real-time ticket lifecycle (<code>new</code> &rarr; <code>served</code>).</li>
          <li><b>Line-Item Checkoffs</b>: Plate-by-plate prep completion tracking.</li>
          <li><b>Rush Prioritization</b>: Visual priority tags and kitchen alerts.</li>
          <li><b>Recall Grace Window</b>: Undo accidental ticket bumps.</li>
        </ul>
      </td>
      <td valign="top">
        <ul>
          <li><b>Executive Dashboard</b>: Revenue velocity, sales totals, and branch leaderboards.</li>
          <li><b>Peak Rush Detector</b>: Automatic Lunch & Dinner rush heuristics.</li>
          <li><b>BIR RR 16-2005</b>: Statutory 12% VAT, Vatable Sales, and VAT-Exempt reporting.</li>
          <li><b>Exports & Audits</b>: Streamed CSV/Excel exports and printable A4 audit reports.</li>
        </ul>
      </td>
    </tr>
    <tr>
      <th align="left">Catalog & Portion Management</th>
      <th align="left">Multi-Branch Governance</th>
      <th align="left">Security & Auditability</th>
    </tr>
    <tr>
      <td valign="top">
        <ul>
          <li><b>Auto Code Engine</b>: Concurrent-safe codes for menu items, staff, and branches.</li>
          <li><b>86'd Quick-Toggle</b>: Instant out-of-stock sync between kitchen and POS.</li>
          <li><b>Portion Countdown</b>: Daily limited-portion tracking per branch.</li>
          <li><b>Category Management</b>: Structured menu categories via Filament modals.</li>
        </ul>
      </td>
      <td valign="top">
        <ul>
          <li><b>Branch Tenancy</b>: Server-enforced branch scoping for managers, menus, and orders.</li>
          <li><b>Role Hierarchy</b>: Owner, System Admin (HQ), Branch Manager, and floor roles.</li>
          <li><b>Activity Logging</b>: Centralized audit trail in <code>/admin/activity-logs</code>.</li>
          <li><b>Centralized Ledger</b>: Global and branch-scoped order history and reprints.</li>
        </ul>
      </td>
      <td valign="top">
        <ul>
          <li><b>Dual-Persona Auth</b>: Employee ID + 4-digit PIN for floor terminals; Email + Password for back office.</li>
          <li><b>Terminal Lock</b>: Server-enforced terminal lock/unlock flow (<code>/terminal/lock</code>) with throttling.</li>
          <li><b>Security Headers</b>: Dedicated middleware for response hardening and active-user checks.</li>
          <li><b>Permission Caching</b>: Preloaded Spatie permissions and rate-limited endpoints.</li>
        </ul>
      </td>
    </tr>
  </tbody>
</table>

---

## Quick Start

### Prerequisites

- **PHP** 8.2+
- **Composer**
- **Node.js & npm**
- **Database**: SQLite (default in `.env.example`), MySQL, or PostgreSQL

### Local Setup

```powershell
# 1. Clone repository and install dependencies
git clone <repository-url> EASYPOS
cd EASYPOS
composer install
npm install

# 2. Configure environment and seed relational database
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed

# 3. Build assets and launch local server
npm run build
php artisan serve
```

You can also use the Composer scripts defined in `composer.json`:

```powershell
# Full one-command setup (installs PHP & JS dependencies, generates key, migrates, builds assets)
composer setup

# Run local server, queue listener, log tail (Pail), and Vite dev server concurrently
composer dev
```

> [!NOTE]
> **Local `.env` Tip**: `.env.example` sets `SESSION_SECURE_COOKIE=true` for HTTPS environments. If you serve locally over plain HTTP (`http://localhost:8000`), set `SESSION_SECURE_COOKIE=false` and `APP_URL=http://localhost:8000` in your local `.env` so session cookies persist in the browser.

> [!NOTE]
> **Station Endpoints**:
>
> - Floor Staff Terminal: `http://localhost:8000/login`
> - Administrative Command Center: `http://localhost:8000/admin`

### Production Bootstrap

`DatabaseSeeder` intentionally refuses to run when `APP_ENV=production` so demo branches, default passwords, and floor PINs are never seeded into live environments. Use `ProductionBootstrapSeeder` to create the initial Owner account from environment variables:

```powershell
# Set BOOTSTRAP_OWNER_NAME, BOOTSTRAP_OWNER_EMAIL, and BOOTSTRAP_OWNER_PASSWORD (min 16 chars)
php artisan migrate --force
php artisan db:seed --class=ProductionBootstrapSeeder --force
```

---

## Seeded Credentials (Local & Testing)

When running `php artisan migrate:fresh --seed` in non-production environments, `RolesAndPermissionsSeeder` provisions two branches (**Manila - B01** and **Cebu - B02**) with the following accounts:

### Floor Staff Touch Terminals (`/login`)

Floor staff sign in using **Employee ID + 4-Digit PIN**:

<table width="100%">
  <thead>
    <tr>
      <th align="left">Station</th>
      <th align="left">Role</th>
      <th align="left">Branch 01 (Manila)</th>
      <th align="left">Branch 02 (Cebu)</th>
      <th align="center">PIN</th>
      <th align="left">Default Route</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><b>POS Register</b></td>
      <td><code>cashier</code></td>
      <td><code>B01-CSH-001</code></td>
      <td><code>B02-CSH-001</code></td>
      <td align="center"><kbd>1234</kbd></td>
      <td><code>/pos</code></td>
    </tr>
    <tr>
      <td><b>Chef Station</b></td>
      <td><code>chef</code></td>
      <td><code>B01-CHF-001</code></td>
      <td><code>B02-CHF-001</code></td>
      <td align="center"><kbd>2345</kbd></td>
      <td><code>/menu</code></td>
    </tr>
    <tr>
      <td><b>Kitchen Display</b></td>
      <td><code>cook</code></td>
      <td><code>B01-COK-001</code></td>
      <td><code>B02-COK-001</code></td>
      <td align="center"><kbd>3456</kbd></td>
      <td><code>/kitchen</code></td>
    </tr>
    <tr>
      <td><b>Floor Void Gate</b></td>
      <td><code>branch-manager</code></td>
      <td><code>B01-MGR-001</code></td>
      <td>&mdash;</td>
      <td align="center"><kbd>9999</kbd></td>
      <td><code>/pos</code> (Manager Approval)</td>
    </tr>
  </tbody>
</table>

### Back-Office Administrative Portal (`/admin/login`)

Back-office users sign in using **Email + Password**:

<table width="100%">
  <thead>
    <tr>
      <th align="left">Role</th>
      <th align="left">Email Address</th>
      <th align="center">Password</th>
      <th align="left">Data Scope</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><code>owner</code></td>
      <td><code>owner@easypos.com</code></td>
      <td align="center"><kbd>password</kbd></td>
      <td>Global (All Branches)</td>
    </tr>
    <tr>
      <td><code>super-admin</code></td>
      <td><code>admin@easypos.com</code></td>
      <td align="center"><kbd>password</kbd></td>
      <td>Global (HQ Operations)</td>
    </tr>
    <tr>
      <td><code>branch-manager</code></td>
      <td><code>mgr-b01@easypos.com</code></td>
      <td align="center"><kbd>password</kbd></td>
      <td>Branch 01 Scoped</td>
    </tr>
  </tbody>
</table>

---

## Architecture & Data Flow

<details>
<summary><b>System Architecture Diagram</b></summary>

```mermaid
flowchart LR
    subgraph Terminals["Floor Touch Terminals"]
        Login["PIN Pad (/login)"] --> Gate{"Station Gate & RBAC"}
        Gate -->|Cashier| POS["POS Register (/pos)"]
        Gate -->|Cook| KDS["Kitchen Board (/kitchen)"]
        Gate -->|Chef| Menu["Menu Catalog (/menu)"]
        POS <--> Lock["Terminal Lock (/terminal/lock)"]
    end

    subgraph Operations["Transactional Operations"]
        POS -->|Checkout| Order["Order & Stock Transaction"]
        Order --> Print["80mm Thermal Receipt"]
        Order --> Ticket["KDS Cook Ticket"]
        POS -->|Manager PIN| Void["Void & Refund Action"]
        Void -.-> CancelTicket["Cancel Ticket & Restock"]
    end

    subgraph BackOffice["Filament Back-Office (/admin)"]
        AdminLogin["Email + Password"] --> Dashboard["BI Dashboard & Rush Alerts"]
        AdminLogin --> Sales["Sales Records & BIR RR 16-2005"]
        Sales --> Exports["CSV / Excel / A4 Audit Print"]
        AdminLogin --> Governance["Branches, Meals, Users, Roles & Audit Logs"]
    end

    Operations <--> DB[("Relational Database")]
    BackOffice <--> DB
```

</details>

---

## Station Routing & RBAC

Every route, Livewire action, Filament resource, and report export enforces server-side authentication, active-user status, and Spatie permission checks. Unauthorized access returns `403 Forbidden`:

<table width="100%">
  <thead>
    <tr>
      <th align="left">Route</th>
      <th align="left">Authentication</th>
      <th align="left">Required Permission / Gate</th>
      <th align="left">Purpose</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td><code>/</code></td>
      <td>Authenticated</td>
      <td>Role-based redirect</td>
      <td>Renders dashboard or redirects strict floor staff to their assigned station</td>
    </tr>
    <tr>
      <td><code>/pos</code></td>
      <td>Floor PIN / Staff</td>
      <td><code>permission:pos.access</code> (<code>throttle:pos</code>)</td>
      <td>Take orders, apply discounts, process payments, request voids</td>
    </tr>
    <tr>
      <td><code>/kitchen</code></td>
      <td>Floor PIN / Staff</td>
      <td><code>permission:kitchen.view</code> (<code>throttle:pos</code>)</td>
      <td>Claim tickets, check off items, bump and recall kitchen orders</td>
    </tr>
    <tr>
      <td><code>/menu</code></td>
      <td>Floor PIN / Staff</td>
      <td><code>permission:menu.view</code> (<code>throttle:menu</code>)</td>
      <td>Toggle 86'd availability, adjust daily portions, manage branch dishes</td>
    </tr>
    <tr>
      <td><code>/terminal/lock</code> &amp; <code>/terminal/unlock</code></td>
      <td>Authenticated</td>
      <td><code>EnsureTerminalUnlocked</code> (unlock throttled <code>30,1</code>)</td>
      <td>Lock and unlock active floor terminals mid-shift</td>
    </tr>
    <tr>
      <td><code>/admin/*</code></td>
      <td>Email &amp; Password</td>
      <td>Filament Panel &amp; Branch Policies</td>
      <td>Dashboard, Sales Records, Branches, Meals, Categories, Orders, Users, Roles, Activity Logs</td>
    </tr>
    <tr>
      <td><code>/admin/sales-records/*</code></td>
      <td>Email &amp; Password</td>
      <td><code>permission:reports.view</code> (<code>throttle:reports</code>)</td>
      <td>A4 periodic audit report and streamed CSV / Excel exports</td>
    </tr>
  </tbody>
</table>

---

## Automated Testing & Quality Tools

EASYPOS uses **PHPUnit 11.5** with **94 test files** organized across unit, feature, end-to-end, performance, adversarial, and security audit suites:

- **`tests/Unit/`** (4 files): Enum/constant integrity, code generator services, support helpers, and floor PIN verification.
- **`tests/Feature/`** (90 files): POS checkout & voids, kitchen lifecycle, menu availability, order progress, Filament panel & resource governance, branch isolation, error views, plus dedicated subdirectories:
  - `Adversarial/` — Tampered inputs, wrong-branch access, and privilege escalation checks.
  - `Auth/` — Floor PIN keypad, rate limiting, and session isolation.
  - `E2E/` — End-to-end operational flows.
  - `Menu/` & `Operations/` — Catalog, portion, and operational workflows.
  - `Performance/` — Query count and performance regression checks.
  - `Security/Audit2026/` — Security audit regression coverage.

### Running Tests & Static Analysis

```powershell
# Clear config, run Composer security audit, and execute the full test suite
composer test

# Run Laravel's test runner directly
php artisan test

# Run PHPUnit directly
php vendor/bin/phpunit --do-not-cache-result
```

Development tooling configured in `composer.json` also includes:

- **Laravel Pint** (`laravel/pint`) for code formatting
- **Larastan / PHPStan** (`larastan/larastan`, `phpstan/phpstan`) for static analysis
- **Rector** (`rector/rector`) and **Dead Code Detector** (`shipmonk/dead-code-detector`)

---

## Repository Structure

<details>
<summary><b>Directory Tree</b></summary>

```text
EASYPOS/
├── app/
│   ├── Domains/
│   │   ├── Audit/              # Activity logging and audit trails
│   │   ├── Branches/           # Multi-branch models, scoping, and governance
│   │   ├── Identity/           # PIN auth, staff RBAC, roles, and policies
│   │   ├── Kitchen/            # KDS Livewire components and ticket lifecycle
│   │   ├── Menu/               # Dishes, categories, availability, and portions
│   │   └── PointOfSale/        # Checkout, orders, payments, voids, and analytics
│   ├── Filament/               # Back-office Admin Portal (/admin)
│   │   ├── Pages/              # Dashboard and SalesRecords
│   │   ├── Resources/          # ActivityLogs, Branches, MealCategories, Meals, Orders, Roles, Users
│   │   └── Widgets/            # Revenue and hourly rush widgets
│   ├── Http/
│   │   ├── Controllers/        # TerminalLockController
│   │   └── Middleware/         # Terminal lock, active user, permission preload, security headers
│   ├── Livewire/               # Shared form components (CurrencyInput, DatePicker, ProductSelect)
│   ├── Models/                 # Base User model
│   ├── Providers/              # AppServiceProvider, AdminPanelProvider
│   └── Support/                # Constants, Backed Enums, sanitizers, CodeGeneratorService
├── database/
│   ├── migrations/             # Relational schema and indexes
│   └── seeders/                # RolesAndPermissionsSeeder, MenuSeeder, ProductionBootstrapSeeder
├── resources/
│   ├── css/app.css             # Tailwind CSS v4 tokens
│   ├── js/components/          # Alpine.js components (e.g. pin-pad.js)
│   └── views/
│       ├── components/pos/     # receipt-slip.blade.php (80mm BIR thermal receipt)
│       ├── filament/pages/     # Admin dashboard and ledger views
│       └── reports/            # periodic-sales-audit.blade.php (A4 BIR tax audit sheet)
├── routes/
│   ├── web.php                 # Station, terminal lock, and report export routes
│   └── auth.php                # Authentication routes
└── tests/
    ├── Unit/                   # Unit tests (4 files)
    └── Feature/                # Feature, E2E, Adversarial, Performance & Security suites (90 files)
```

</details>

---

## Thermal & Print Specifications

<table width="100%">
  <thead>
    <tr>
      <th width="50%" align="left">80mm Thermal Receipt (POS)</th>
      <th width="50%" align="left">A4 Periodic BIR Tax Audit Sheet</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td valign="top">
        <ul>
          <li><b>Target View</b>: <code>resources/views/components/pos/receipt-slip.blade.php</code></li>
          <li><b>Dimensions</b>: 72mm printable width on standard 80mm roll.</li>
          <li><b>Compliance</b>: Store TIN, MIN, POS Machine Serial No., Cashier ID.</li>
          <li><b>Exemptions</b>: Senior Citizen / PWD ID acknowledgment lines.</li>
        </ul>
      </td>
      <td valign="top">
        <ul>
          <li><b>Target View</b>: <code>resources/views/reports/periodic-sales-audit.blade.php</code></li>
          <li><b>Dimensions</b>: Standard A4 portrait margins (<code>12mm 10mm 12mm 10mm</code>).</li>
          <li><b>Regulations</b>: BIR Revenue Regulation RR 16-2005 tax schedule.</li>
          <li><b>Ledger</b>: Vatable Sales, 12% Output VAT, VAT-Exempt, Net Tax Due.</li>
        </ul>
      </td>
    </tr>
  </tbody>
</table>

---

## Additional Documentation

- [AGENTS.md](AGENTS.md) — Repository architecture, authorization boundaries, and engineering conventions
- [DEPLOYMENT.md](DEPLOYMENT.md) — Deployment checklist and environment configuration
- [RBAC_AUTHORIZATION_MATRIX.md](RBAC_AUTHORIZATION_MATRIX.md) — Role and permission matrix
- [SECURITY_AUDIT.md](SECURITY_AUDIT.md) — Security findings and hardening controls
- [ERROR_VIEWS_GUIDE.md](ERROR_VIEWS_GUIDE.md) — Error page behavior and status code handling
- [PERFORMANCE.md](PERFORMANCE.md) — Performance investigation and optimization notes
- [RULE.md](RULE.md) — Testing standards and verification requirements

---

## License

EASYPOS is open-sourced software licensed under the [MIT license](LICENSE).
