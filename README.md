# HOMIQ

**A Smarter Way to Manage Living.** HOMIQ is a web app for running a boarding house. The owner and staff use it for rooms and beds, tenants, move-ins and move-outs, monthly bills and payments, and maintenance, and the dashboard shows occupancy and collections at a glance. Tenants get their own login, made for phones, where they see their room, bills, balance and payment history and can report problems.

![Dashboard](docs/screenshots/dashboard.png)

## Features

**For the owner and staff**

- **Rooms and beds:** rooms with a number of beds, a monthly rate per bed, and amenities. A room board shows each bed as taken or free, with every room marked *Full*, *Has vacancy* or *Closed*.
- **Tenants:** contact details, emergency contact, school or work, notes, and a full history of stays.
- **Move in, move out, transfer:** a move-in needs a free bed in an open room. The tenant's rate is locked in when they move in, so later rate changes never affect current tenants. Move-out records what happens to the deposit (refunded, applied to the balance, or still held) and is refused while the tenant owes money, unless the deposit covers it.
- **Monthly billing:** one action creates the month's bills for every current tenant, with rent prorated for anyone who moved in after the 1st. Staff then add electricity, water and other charges. Running it twice creates no duplicates.
- **Payments:** cash, GCash or bank transfer, never more than the balance. A bill's charges lock once it has a payment, so statements stay honest.
- **Maintenance:** requests from tenants or staff go from *Open* to *In progress* to *Resolved*, and resolving one needs a note saying what was done.
- **Dashboard:** occupancy, vacant beds, amounts billed, collected and outstanding, overdue bills and open requests. Charts cover collections, billed against collected, occupancy over time, and unpaid balances by how late they are. Every number comes from the data.
- **Printable reports:** collections by date range (by day and payment method), unpaid balances by tenant, and a statement of account per tenant with a running balance.
- **Staff accounts (admin only):** add, edit, deactivate and reactivate staff. Admins can't lock themselves out, and the last active admin can't be removed.

**For tenants**

- A home screen with the current balance, the next due date, their room and roommates, and their latest bills.
- Every bill in detail, payment history, and a printable statement of account.
- Problem reports with a clear status and the office's note once fixed.
- Tenants only ever see their own records.

## Screenshots

| Sign in | Room board |
|---|---|
| ![Sign in](docs/screenshots/login.png) | ![Rooms](docs/screenshots/rooms.png) |

| A bill with a partial payment | Billing for the month |
|---|---|
| ![Bill](docs/screenshots/bill.png) | ![Billing](docs/screenshots/billing.png) |

| Tenant record | Maintenance board |
|---|---|
| ![Tenant](docs/screenshots/tenant.png) | ![Maintenance](docs/screenshots/maintenance.png) |

| Unpaid balances report | Statement of account |
|---|---|
| ![Unpaid balances](docs/screenshots/report-balances.png) | ![Statement](docs/screenshots/statement.png) |

| Tenant portal (phone) | A bill in the portal | Staff menu on a phone |
|---|---|---|
| <img src="docs/screenshots/portal-home.png" width="260" alt="Tenant portal home"> | <img src="docs/screenshots/portal-bill.png" width="260" alt="A bill in the tenant portal"> | <img src="docs/screenshots/mobile-menu.png" width="260" alt="Staff menu on a phone"> |

## Built with

Laravel 13 (PHP 8.3+), MySQL 8, Blade, Tailwind CSS 4, Alpine.js and Chart.js, with Heroicons and self-hosted Fraunces and Plus Jakarta Sans fonts. Tests use PHPUnit with an in-memory SQLite database.

## Setup on Windows with Laragon

**You need:** [Laragon](https://laragon.org/) with PHP 8.3 or newer and MySQL 8, plus Composer and Node.js 20 or newer (both come with Laragon Full).

1. **Get the code.** Clone the project into Laragon's web folder:
   ```powershell
   cd C:\laragon\www
   git clone https://github.com/resaintapaya-png/Homiq.git
   cd Homiq
   ```
2. **Start Laragon** (*Start All*), so MySQL is running.
3. **Create the database.** In Laragon, open *Database* and create a database named `homiq`, or run:
   ```powershell
   mysql -u root -e "CREATE DATABASE homiq CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   ```
4. **Install and configure:**
   ```powershell
   composer install
   copy .env.example .env
   php artisan key:generate
   php artisan migrate --seed
   npm install --include=dev
   npm run build
   ```
   `.env.example` is already set for Laragon (MySQL `root` with no password on port 3306, timezone `Asia/Manila`).
5. **Open the app.** Laragon serves it at **http://homiq.test** (right-click Laragon, then *Reload* if the address is new). Without Laragon's virtual hosts, run `php artisan serve` and open http://127.0.0.1:8000.

While you're changing styles or scripts, run `npm run dev` instead of `npm run build`.

## Demo accounts

`php artisan migrate --seed` loads a realistic demo residence. It only runs when `APP_ENV` is `local` or `testing` and refuses to run in production. Every account's password is `password`.

| Email | Role | Lands on |
|---|---|---|
| `admin@homiq.test` | Admin (owner) | Dashboard, with staff accounts, room rates and room closing |
| `staff@homiq.test` | Staff | Dashboard, without the admin-only actions |
| `tenant@homiq.test` | Tenant (Andrea Villanueva, room 203) | Tenant portal |

The demo has 12 rooms on three floors (one closed for repairs), 31 tenants (23 current, 6 former, 2 not yet moved in) and six months of bills, payments, move-ins, move-outs, a transfer, a rate change and maintenance requests. All dates are relative to today. [DEMO.md](DEMO.md) is a guided walkthrough.

To start again from a clean demo: `php artisan migrate:fresh --seed`.

## How it works

**The monthly cycle**

1. Early in the month, staff open **Billing** and press **Generate *Month* bills**. Every current tenant gets one bill: rent at their locked-in rate, due on the 5th (`HOMIQ_BILL_DUE_DAY` in `.env`). Anyone who moved in after the 1st pays only for the days they were there.
2. Staff read the meters and add **electricity, water and other charges** to each bill.
3. Tenants pay at the office or by GCash or bank transfer, and staff **record each payment** on the bill. A bill shows as *Unpaid*, *Partly paid* or *Paid*, and as *Overdue* once its due date passes with money still owed. Status is always worked out from payments, never stored.
4. The **dashboard** and **Reports** show what was billed, what came in, and who is behind.

**Rules the app enforces**

- A tenant has at most one current stay, and a room never holds more tenants than beds. Move-ins lock the room's row, so two staff can't take the last bed at the same time.
- A room can't be closed, or have beds removed, while tenants would be left without one.
- Move-out is refused while money is owed, unless the deposit is applied and covers it. That records a "Deposit applied" payment, which reports keep apart from money received. Moving out turns off the tenant's portal login.
- A transfer moves out and in on the same date in one step; the deposit carries over and the new room's rate applies.
- Payments can't be more than the balance or dated in the future. Charges can't change once a bill has a payment.
- Only admins change room rates, close or reopen rooms, delete records added by mistake, and manage staff accounts.

## Project structure

```
app/
  Enums/          Roles, room and deposit status, payment methods, bill and request status (each with a label)
  Exceptions/     One domain exception per module, with plain-English messages
  Http/
    Controllers/  Thin controllers: validate, authorize, call a service, respond
    Middleware/   `role:` and `active` (signs out deactivated users)
    Requests/     Form requests with the validation rules and messages
  Models/         Eloquent models with relationships and query scopes
  Policies/       Who may see and do what, including tenant isolation
  Queries/        Dashboard metrics and the collections report
  Services/       Every business rule: stays, billing, payments, maintenance, statements, staff accounts
  Support/        Money formatting
config/homiq.php  Bill due day and currency symbol
database/seeders/ Demo accounts and the demo residence (local and testing only)
resources/
  css/app.css     Design tokens (Tailwind 4 @theme): ink, paper, line, gold…
  js/             Alpine.js, and the dashboard charts as a separate bundle
  views/          Blade pages; reusable pieces are in views/components
routes/web.php    Staff, admin-only and tenant-portal route groups
tests/            Feature tests for every rule and role, plus unit tests
```

## Testing

```powershell
php artisan test        # the full suite, on in-memory SQLite
vendor/bin/pint         # code style
npm run build           # front-end build
```

The tests cover every business rule (bed capacity, the locked-in rate, move-out with unpaid bills, transfers, monthly generation and proration, locked charges, payment limits, maintenance status) as well as access: guests, each role's home page, admin-only pages, deactivated users, and tenants being unable to open each other's records. The demo data is tested too, including on awkward dates such as month ends and leap days.

## Troubleshooting

| Problem | Fix |
|---|---|
| `SQLSTATE[HY000] [2002]` or "connection refused" | MySQL isn't running. Start Laragon (*Start All*). |
| `Unknown database 'homiq'` | Create the database (setup step 3), then run `php artisan migrate --seed`. |
| The page has no styling, or "Vite manifest not found" | Run `npm run build`, or keep `npm run dev` running. |
| `npm run build` says `vite` isn't found | `NODE_ENV=production` is set on your machine. Run `npm install --include=dev`. |
| http://homiq.test doesn't open | Reload Laragon so it creates the virtual host, or use `php artisan serve`. |
| "No application encryption key" | Run `php artisan key:generate`. |
| Dates or due days look a day off | Check `APP_TIMEZONE=Asia/Manila` in `.env`, then run `php artisan config:clear`. |
| The demo seeder did nothing | It skips if rooms already exist. Use `php artisan migrate:fresh --seed` to start over. |
| "This account is no longer active" at sign-in, or signed out suddenly | The staff account was deactivated, or the tenant has moved out. An admin can reactivate staff from *Staff accounts*; moving a tenant back in turns their login back on. |

## License

MIT.
