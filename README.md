# Multi-Vendor Marketplace — Laravel Checkout & Order Engine

A production-grade, modular multi-vendor checkout system built with Laravel 11. Customers can add products from multiple vendors to a single cart; on checkout the system automatically splits the cart into per-vendor orders, deducts stock atomically, and simulates payment — all within a single database transaction.

---

## Table of Contents

- [Architecture Overview](#architecture-overview)
- [Requirements](#requirements)
- [Setup Instructions](#setup-instructions)
- [Credentials](#credentials)
- [API Reference](#api-reference)
- [Running Tests](#running-tests)
- [Scheduled Commands](#scheduled-commands)
- [Design Decisions & Trade-offs](#design-decisions--trade-offs)

---

## Architecture Overview

```
app/
├── Events/                     # Domain events
│   ├── OrderPlaced.php
│   └── PaymentSucceeded.php
├── Listeners/                  # Event handlers
│   ├── SendOrderConfirmationEmail.php
│   └── LogPaymentSucceeded.php
├── Mail/
│   └── OrderConfirmationMail.php
├── Models/                     # Eloquent models
│   ├── User.php
│   ├── Vendor.php
│   ├── Product.php
│   ├── Cart.php
│   ├── CartItem.php
│   ├── Order.php
│   ├── OrderItem.php
│   └── Payment.php
├── Policies/
│   └── OrderPolicy.php         # Customer can view own orders; admin sees all
├── Providers/
│   ├── AppServiceProvider.php  # Service container bindings
│   ├── AuthServiceProvider.php # Policy & Gate registration
│   └── EventServiceProvider.php
├── Services/
│   ├── CartService.php         # Add / update / remove / view cart
│   └── CheckoutService.php     # Multi-vendor split, stock lock, order creation
│   ├── ProductService.php      # view. search and filter Product
│   └── OrderService.php        # View, ordr details view, Status update
└── Http/
    ├── Controllers/
    │   ├── Auth/AuthController.php
    │   ├── Customer/
    │   │   ├── CartController.php
    │   │   ├── CheckoutController.php
    │   │   └── OrderController.php
    │   ├── Admin/OrderController.php
    │   └── ProductController.php
    ├── Middleware/EnsureIsAdmin.php
    └── Requests/               # Form Request validation
        ├── Auth/{Login,Register}Request.php
        ├── Cart/{AddToCart,UpdateCartItem}Request.php
        └── Checkout/CheckoutRequest.php
```

### Data Flow — Checkout

```
POST /api/checkout
        │
        ▼
CheckoutController
        │
        ▼
CheckoutService::process()
        │
        ├─ 1. Load cart + eager-load items.product.vendor
        ├─ 2. SELECT ... FOR UPDATE on all products (pessimistic lock)
        ├─ 3. Validate stock for every item → throw ValidationException on failure
        ├─ 4. Group CartItems by vendor_id
        │
        └─ for each vendor group (inside DB::transaction):
              ├─ Create Order (status: confirmed)
              ├─ Create OrderItems (snapshot name + price)
              ├─ Atomic stock decrement: UPDATE products SET stock = stock - ? WHERE stock >= ?
              └─ Create Payment (status: paid, paid_at: now())
        │
        ├─ 5. Delete all CartItems
        └─ 6. Dispatch OrderPlaced + PaymentSucceeded events
```

---

## Requirements

| Dependency      | Version                    |
| --------------- | -------------------------- |
| PHP             | ^8.2                       |
| Laravel         | ^11.0                      |
| MySQL / MariaDB | 8.0+ (or SQLite for tests) |
| Composer        | ^2.5                       |

---

## Setup Instructions

### 1. Clone & Install

```bash
git clone https://github.com/jitendra314/Multi-vendor-checkout-and-order-engine.git
cd Multi-vendor-checkout-and-order-engine
composer install
```

### 2. Environment

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` and set your database credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=marketplace
DB_USERNAME=root
DB_PASSWORD=your_password
```

### 3. Database

```bash
php artisan migrate
php artisan db:seed
```

### 4. Run the Development Server

```bash
php artisan serve
# API available at http://localhost:8000/api
```

### 5. (Optional) Run the Scheduler

To activate the auto-cancel-unpaid-orders job locally:

```bash
php artisan schedule:work
```

In production, add this to cron:

```cron
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

### 6. Mail (Optional)

The app uses `MAIL_MAILER=log` by default — confirmation emails are written to `storage/logs/laravel.log`. To use Mailpit locally:

```bash
# Install Mailpit, then:
MAIL_MAILER=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
```

---

## Credentials

All seeded passwords are `password`.

### Admin

| Field    | Value                    |
| -------- | ------------------------ |
| Email    | `admin@marketplace.test` |
| Password | `password`               |
| Role     | `admin`                  |

### Sample Customers

| Name          | Email                |
| ------------- | -------------------- |
| Alice Johnson | `alice@example.test` |
| Bob Smith     | `bob@example.test`   |
| Carol Davis   | `carol@example.test` |

### Vendors (not auth users — they are sellers)

| Vendor               | Email                      |
| -------------------- | -------------------------- |
| TechNova Electronics | `vendor@technova.test`     |
| GreenLeaf Organics   | `vendor@greenleaf.test`    |
| UrbanThreads Apparel | `vendor@urbanthreads.test` |

---

## API Reference

All authenticated endpoints require:

```
Authorization: Bearer <sanctum_token>
Content-Type: application/json
Accept: application/json
```

### Authentication

| Method | Endpoint             | Auth | Description                  |
| ------ | -------------------- | ---- | ---------------------------- |
| POST   | `/api/auth/register` | —    | Register a new customer      |
| POST   | `/api/auth/login`    | —    | Login → returns Bearer token |
| POST   | `/api/auth/logout`   | ✓    | Revoke current token         |
| GET    | `/api/auth/me`       | ✓    | Get authenticated user       |

#### Register

```json
POST /api/auth/register
{
  "name": "Jane Doe",
  "email": "jane@example.com",
  "password": "secret1234",
  "password_confirmation": "secret1234"
}
```

#### Login

```json
POST /api/auth/login
{
  "email": "alice@example.test",
  "password": "password"
}
// Response: { "token": "1|abc...", "user": { ... } }
```

---

### Products & Vendors (Public)

| Method | Endpoint                     | Description                                  |
| ------ | ---------------------------- | -------------------------------------------- |
| GET    | `/api/products`              | List active products (`?vendor_id=&search=`) |
| GET    | `/api/products/{id}`         | Product detail                               |
| GET    | `/api/vendors`               | List all active vendors                      |
| GET    | `/api/vendors/{id}/products` | Products for a vendor                        |

---

### Cart (Customer)

| Method | Endpoint               | Description                         |
| ------ | ---------------------- | ----------------------------------- |
| GET    | `/api/cart`            | View cart grouped by vendor         |
| POST   | `/api/cart/items`      | Add item `{ product_id, quantity }` |
| PUT    | `/api/cart/items/{id}` | Update quantity `{ quantity }`      |
| DELETE | `/api/cart/items/{id}` | Remove one item                     |
| DELETE | `/api/cart`            | Clear entire cart                   |

#### Example: Add to Cart

```json
POST /api/cart/items
{
  "product_id": 3,
  "quantity": 2
}
```

#### Example: Cart Response

```json
{
    "cart": { "id": 1, "total": 194.98 },
    "vendors": [
        {
            "vendor": {
                "id": 1,
                "name": "TechNova Electronics",
                "slug": "technova-electronics"
            },
            "items": [
                {
                    "id": 1,
                    "product": {
                        "id": 3,
                        "name": "4K Ultra HD Webcam",
                        "price": "89.99",
                        "stock": 35
                    },
                    "quantity": 2,
                    "subtotal": 179.98
                }
            ],
            "subtotal": 179.98
        }
    ]
}
```

---

### Checkout (Customer)

| Method | Endpoint        | Description                        |
| ------ | --------------- | ---------------------------------- |
| POST   | `/api/checkout` | Process checkout → split by vendor |

#### Example Response

```json
{
    "message": "Checkout successful! Your orders have been placed.",
    "order_count": 2,
    "orders": [
        {
            "order_number": "ORD-A1B2C3D4-512",
            "vendor": { "id": 1, "name": "TechNova Electronics" },
            "status": "processing",
            "total": "179.98",
            "item_count": 1,
            "payment": {
                "reference": "PAY-XYZABC123456",
                "status": "paid",
                "paid_at": "2024-01-15T10:30:00.000000Z"
            }
        },
        {
            "order_number": "ORD-E5F6G7H8-893",
            "vendor": { "id": 2, "name": "GreenLeaf Organics" },
            "status": "processing",
            "total": "14.99",
            "item_count": 1,
            "payment": {
                "reference": "PAY-DEFGHI789012",
                "status": "paid",
                "paid_at": "2024-01-15T10:30:00.000000Z"
            }
        }
    ]
}
```

---

### Customer Orders

| Method | Endpoint           | Description                  |
| ------ | ------------------ | ---------------------------- |
| GET    | `/api/orders`      | My order history (paginated) |
| GET    | `/api/orders/{id}` | Full order detail            |

---

### Admin Orders

All admin routes require `role = admin`.

| Method | Endpoint                        | Description                                           |
| ------ | ------------------------------- | ----------------------------------------------------- |
| GET    | `/api/admin/orders`             | All orders (`?vendor_id=&user_id=&status=&from=&to=`) |
| GET    | `/api/admin/orders/stats`       | Dashboard stats                                       |
| GET    | `/api/admin/orders/{id}`        | Full order detail                                     |
| PATCH  | `/api/admin/orders/{id}/status` | Update order status                                   |

#### Status Update

```json
PATCH /api/admin/orders/42/status
{
  "status": "shipped"
}
```

Valid statuses: `pending`, `confirmed`, `processing`, `shipped`, `delivered`, `cancelled`

---

## Running Tests

```bash
# All tests (uses SQLite in-memory)
php artisan test

# With coverage
php artisan test --coverage

# Specific suite
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature

# Specific file
php artisan test tests/Feature/CheckoutTest.php
```

Test suites included:

| File                                 | Coverage                                                                    |
| ------------------------------------ | --------------------------------------------------------------------------- |
| `tests/Feature/CartTest.php`         | Add, update, remove, clear, grouping, stock validation                      |
| `tests/Feature/CheckoutTest.php`     | Multi-vendor split, stock deduction, events, empty cart, insufficient stock |
| `tests/Feature/AdminOrderTest.php`   | Listing, filtering, status update, role enforcement                         |
| `tests/Unit/CheckoutServiceTest.php` | Service-layer unit tests with mocked DB                                     |

---

## Scheduled Commands

| Job                    | Schedule        | Description                                                           |
| ---------------------- | --------------- | --------------------------------------------------------------------- |
| `cancel-unpaid-orders` | Every 5 minutes | Cancels orders stuck in `pending` with unpaid payment for >30 minutes |

Defined in `routes/console.php` using the fluent scheduler API.

---

## Design Decisions & Trade-offs

### 1. Transaction + Pessimistic Locking for Race Conditions

`CheckoutService` wraps the entire checkout in `DB::transaction()` and issues `SELECT ... FOR UPDATE` on all involved products before validation. Stock is then decremented with an atomic conditional query:

```sql
UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?
```

This guards against the classic TOCTOU (time-of-check / time-of-use) race condition where two concurrent requests both pass the stock check but together exhaust inventory.

**Trade-off:** `FOR UPDATE` locks rows for the duration of the transaction, which adds latency under high concurrency. A Redis-based distributed lock or optimistic locking (via a `version` column) would scale better for very high-throughput scenarios.

### 2. Price Snapshots in OrderItems

`order_items` stores `product_name` and `unit_price` at the time of purchase — not a foreign key lookup. This means historical orders are unaffected by future price changes or product deletions. The `product_id` FK is retained for analytics but marked `restrictOnDelete` to prevent silent data loss.

### 3. One Cart per User (DB-backed)

The cart is stored in the database rather than the session, enabling multi-device access and admin inspection. Each user has at most one active cart enforced by a unique index on `carts.user_id`.

**Trade-off:** Session carts would be faster and require no DB writes on every add, but lose persistence across logins.

### 4. Events are Dispatched Outside the Transaction

`OrderPlaced` and `PaymentSucceeded` are fired after `DB::transaction()` commits. This prevents the edge case where a queued listener begins processing before the commit is visible to other DB connections.

### 5. Simulated Payment

The `Payment` record is created inside the checkout transaction and immediately marked `paid`. In production, you would:

1. Create a `pending` payment record.
2. Redirect the customer to a payment gateway.
3. Handle the webhook callback to mark it `paid` and trigger `PaymentSucceeded`.

### 6. Soft Deletes

`users`, `vendors`, `products`, and `orders` use `SoftDeletes`. This preserves referential integrity for historical orders when a product or vendor is deactivated.

### 7. Admin via Gate, not separate Guard

Admin access is enforced with a `Gate::define('admin', ...)` and the `EnsureIsAdmin` middleware rather than a separate Sanctum guard. This keeps token issuance simple while still restricting routes. For a multi-tenant or vendor-portal scenario, a dedicated `VendorGuard` would be the right extension point.

### 8. Assumptions

- A vendor is a logical seller entity, not an authenticated user. Vendor authentication/portal was out of scope.
- Shipping and tax are not modelled; `total = subtotal` as a deliberate simplification.
- Currency is implicitly USD with decimal storage. A `money-php` library and explicit currency column would be needed for multi-currency.
- The `QUEUE_CONNECTION=sync` default means listeners run synchronously. Set `QUEUE_CONNECTION=redis` and run `php artisan queue:work` to move them async in production.
