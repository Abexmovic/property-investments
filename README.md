# Property Investments — Fractional Real Estate API & Demo Platform

A production-style **fractional property investment API** built with **Laravel** and **Laravel Sanctum**, paired with a lightweight **Blade + Tailwind CSS** demo frontend. Users can fund a Naira wallet through a signed, idempotent payment webhook flow, inspect an immutable financial ledger, and co-own vetted properties in unit shares backed by database transactions and pessimistic row locking.

---

## What Problem This Solves

Real estate traditionally requires large lump sums of capital, locking out everyday investors. Fractional property ownership splits a vetted property into affordable, uniform **units** denominated in **integer Naira (NGN)** so multiple investors can co-own shares, track wallet balances through an auditable ledger, and buy units safely even under concurrent traffic.

---

## Tech Stack

- **Language & Framework:** PHP 8.2+ (tested on PHP 8.5), Laravel 13, Laravel Sanctum (API token auth)
- **Databases:** MySQL 8.x (primary local/production database via Docker Compose), SQLite in-memory (fast isolated PHPUnit runs)
- **Frontend (Demo Layer):** Laravel Blade + Tailwind CSS + vanilla JavaScript (`fetch` consuming the same `/api/*` endpoints)
- **Testing & CI:** PHPUnit Feature Tests, GitHub Actions CI

---

## How to Run Locally (Step by Step)

### 1. Clone and install dependencies
```bash
git clone <your-repo-url> property-investments
cd property-investments
composer install
```

### 2. Configure environment
```bash
cp .env.example .env
php artisan key:generate
```
Set a strong random secret in `.env` for webhook HMAC verification:
```env
PAYMENT_PROVIDER=mock
PAYMENT_CURRENCY=NGN
PAYMENT_WEBHOOK_SECRET=replace-with-a-strong-random-webhook-secret
PAYMENT_DEMO_SIMULATION=true
```

### 3. Choose your local database
- **Option A — MySQL with Docker Compose (recommended):**
  ```bash
  docker compose up -d
  ```
  Ensure `.env` has:
  ```env
  DB_CONNECTION=mysql
  DB_HOST=127.0.0.1
  DB_PORT=3306
  DB_DATABASE=property_investments
  DB_USERNAME=root
  DB_PASSWORD=secret
  ```
- **Option B — SQLite (zero-setup quick local demo):**
  Create an empty `database/database.sqlite` file and set in `.env`:
  ```env
  DB_CONNECTION=sqlite
  ```

### 4. Run migrations and seed demo data
```bash
php artisan migrate --seed
```

### 5. Start the application
```bash
php artisan serve
```
Visit **`http://127.0.0.1:8000`** for the demo UI, or send API requests to **`http://127.0.0.1:8000/api/...`**.

---

## Seeded Demo Accounts (Local Demo Only)

> **Security notice:** These credentials are for local exploration and interviews only. Never use seeded passwords in staging or production.

| Role | Email | Password | Initial Wallet |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@propertyinvestments.test` | `AdminPass123!` | ₦0 |
| **Investor** | `investor@propertyinvestments.test` | `InvestorPass123!` | ₦250,000 |

Seeding also creates **4 sample properties** (3 open in Lagos & Abuja, 1 fully funded).

---

## Main API Endpoints

All API responses follow a consistent JSON envelope:
```json
{
  "success": true,
  "message": "Human readable summary.",
  "data": {}
}
```

| Method | Endpoint | Access | Description |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/auth/register` | Public (throttled) | Register user (`user` role) + create wallet + return Sanctum token |
| `POST` | `/api/auth/login` | Public (throttled) | Authenticate and return Sanctum plain-text token |
| `POST` | `/api/auth/logout` | Authenticated | Revoke current access token |
| `GET` | `/api/auth/me` | Authenticated | Return authenticated user profile and wallet balance |
| `GET` | `/api/properties` | Authenticated | List properties (supports `?status=` and `?search=`) |
| `GET` | `/api/properties/{id}` | Authenticated | View a single property's details and remaining units |
| `POST` | `/api/properties` | **Admin only** | Create a new property (`open`, `funded`, or `closed`) |
| `PUT/PATCH` | `/api/properties/{id}` | **Admin only** | Update property details, units, or status |
| `DELETE` | `/api/properties/{id}` | **Admin only** | Delete property (blocked if investments already exist) |
| `GET` | `/api/wallet` | Authenticated | Current user's wallet, total invested, pending payments, recent ledger |
| `GET` | `/api/wallet/transactions` | Authenticated | Current user's full ledger transaction history |
| `GET` | `/api/wallets/{wallet}` | Owner only (Policy) | Fetch wallet by ID (returns `403` for other users) |
| `POST` | `/api/wallet/deposit` | Authenticated | Initiate deposit; creates a `pending` payment with unique reference |
| `POST` | `/api/wallet/demo-confirm` | Authenticated (Mock only) | Demo UI helper that signs and triggers the webhook server-side |
| `POST` | `/api/webhooks/payment` | Provider Webhook (Signed, throttled) | Verify HMAC signature and credit wallet idempotently |
| `GET` | `/api/investments` | Authenticated | List current user's investments |
| `GET` | `/api/investments/{id}` | Owner only (Policy) | View single investment (returns `403` for other users) |
| `POST` | `/api/investments` | Authenticated | Buy property units atomically inside a locked transaction |

---

## Payment webhook safety

Payment webhooks arrive over the public internet and can be retried by providers or forged by attackers. This API protects wallet deposits with four layers inside `PaymentService`:

1. **Signature verification (timing-safe):** Every incoming webhook must include an HMAC-SHA512 signature (`X-Webhook-Signature` or `X-Paystack-Signature`) computed over the raw JSON request body using `PAYMENT_WEBHOOK_SECRET` from `.env`. Verification uses PHP's `hash_equals()` so attackers cannot use timing attacks to guess the signature. Bad or missing signatures are immediately rejected with `401 Unauthorized` before touching the database.
2. **Database transactions:** Marking a payment `success`, adding money to the `wallets` table, and inserting a `ledger_transactions` row all run inside one `DB::transaction()`. If any step fails, everything rolls back cleanly.
3. **Row locking (`lockForUpdate`):** When processing a webhook, the `payments` row is locked first (`SELECT ... FOR UPDATE` in MySQL), followed by the `wallets` row. If two identical webhook requests arrive at the exact same millisecond, the second request waits at the lock until the first finishes.
4. **Idempotency:** Each deposit has a unique `reference`. Once the first webhook updates the payment status from `pending` to `success` (or `failed`), any repeat delivery sees that `status !== 'pending'` and exits safely without crediting the wallet again. Failed webhooks mark the payment `failed` and never alter the wallet balance. Webhook logs record the reference and amount while never logging secrets.

---

## Money handling

- **Integer Naira only:** All monetary fields (`total_value`, `price_per_unit`, `wallets.balance`, `payments.amount`, `investments.total_amount`, and `ledger_transactions.amount`, `balance_before`, `balance_after`) are stored as **unsigned 64-bit integers (`unsignedBigInteger`) in Naira**, never floating-point numbers (`float`/`double`). Floating-point binary math cannot represent base-10 fractions accurately and causes subtle penny-drift bugs; integers guarantee exact arithmetic (`units * price_per_unit`) and `FormRequest` validation rejects decimals with `422`.
- **Immutable ledger:** Every wallet balance change writes a `ledger_transactions` record inside the same transaction recording `type` (`deposit`, `investment`, `refund`, `payout`), `amount`, `balance_before`, `balance_after`, unique `reference`, `status`, and timestamps.
- **Concurrency on investments:** `InvestmentService::invest()` acquires pessimistic locks in a consistent order (property first, then wallet) inside `DB::transaction()`, checks that the property is `open`, has enough `available_units`, and the user has sufficient wallet balance. If two buyers compete for the final unit, one succeeds and the second sees `available_units = 0` (status `funded`) and is rejected cleanly.

---

## Payment Provider Note (Mocked for Portfolio Demo)

No real payment gateway keys are used or required. Deposit initiation and webhook verification run through `App\Services\Payments\MockPaymentProvider`, which implements `App\Services\Payments\PaymentProviderInterface`. You can drop in a real provider (such as Paystack) later by adding a new implementation of `PaymentProviderInterface` and switching `PAYMENT_PROVIDER` in `.env` without modifying controllers or ledger logic.

The Wallet demo page (`/wallet`) includes a clearly labelled **Demo Webhook Simulator** (`Demo: Confirm Payment` / `Fail`). It calls `/api/wallet/demo-confirm`, which signs the payload on the server using `PAYMENT_WEBHOOK_SECRET` and runs the exact same `PaymentService::handleWebhook()` path as a real provider.

---

## How to Run the Tests

PHPUnit uses an isolated SQLite `:memory:` database configured in `phpunit.xml`:

```bash
php artisan test
```

What is covered:
- User registration (including wallet creation & ignoring tampered `role`), login, wrong-password rejection, `/auth/me`, and logout.
- Non-admin `403` protection and full admin CRUD on properties, plus float-rejection validation.
- Deposit initiation generating unique `DEP-...` references in `pending` state.
- Webhook rejection on invalid HMAC signature (`401`, wallet untouched).
- Valid signed webhook crediting wallet once and writing a balanced ledger entry.
- **Centrepiece idempotency test:** Sending the exact same signed webhook twice credits the wallet **only once** and creates **one** ledger entry.
- Failed payment webhook leaving wallet balance unchanged.
- Investment purchase deducting wallet, decrementing units, marking sold-out properties `funded`, and writing investment + ledger rows.
- Insufficient wallet balance and closed-property investment failures leaving database state untouched.
- Strict user isolation (`403` when accessing another user's wallet or investment by ID, scoped listing endpoints).
- Blade demo UI routes & demo webhook simulator flow.

---

## Linux Server Deployment Notes (Nginx + PHP-FPM)

1. **Server prerequisites:**
   - PHP 8.2+ with `php-fpm` and required extensions: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
   - MySQL 8.x, Composer, and Nginx.
2. **Environment & build setup:**
   ```bash
   composer install --no-dev --optimize-autoloader
   cp .env.example .env
   php artisan key:generate
   ```
   Set `APP_ENV=production`, `APP_DEBUG=false`, `PAYMENT_DEMO_SIMULATION=false`, your MySQL credentials, and a strong `PAYMENT_WEBHOOK_SECRET`.
3. **Database & caching:**
   ```bash
   php artisan migrate --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
4. **Nginx + PHP-FPM (high level):**
   Point Nginx's `root` to `/var/www/property-investments/public`, pass PHP requests to the PHP-FPM Unix socket (`fastcgi_pass unix:/run/php/php8.3-fpm.sock;`), and route all non-file requests via `try_files $uri $uri/ /index.php?$query_string;`. Terminate TLS (HTTPS) in front of the app so bearer tokens and webhook payloads are encrypted in transit.
5. **Queue & scheduler notes:**
   Core deposit webhook and investment operations run synchronously inside database transactions for immediate consistency. If you later offload email notifications or analytics jobs, configure `QUEUE_CONNECTION=database` with a Supervisor worker (`php artisan queue:work`) and add `* * * * * php /var/www/property-investments/artisan schedule:run >> /dev/null 2>&1` to cron.
