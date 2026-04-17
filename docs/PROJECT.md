# Inventory Management System — Full Project Documentation

> **Stack:** Laravel 12 · PHP 8.4 · MySQL 8 · Docker · Laravel Sanctum · DomPDF
> **Type:** REST API (JSON) — no frontend included
> **Purpose:** Complete inventory system for a single shop owner (Nepali market)

---

## Table of Contents

1. [What This Project Does](#1-what-this-project-does)
2. [Technology Stack — What and Why](#2-technology-stack)
3. [Project Directory Structure](#3-project-directory-structure)
4. [Docker — How It Works](#4-docker)
5. [Database Schema](#5-database-schema)
6. [Laravel Concepts Used](#6-laravel-concepts-used)
7. [Authentication System](#7-authentication-system)
8. [API Modules](#8-api-modules)
9. [Error Handling](#9-error-handling)
10. [How to Run the Project](#10-how-to-run)
11. [Default Credentials](#11-default-credentials)

---

## 1. What This Project Does

This is the **backend** of an Inventory Management System. It exposes a REST API that a frontend (React, Vue, mobile app, etc.) can call to manage a shop's inventory.

**Features:**
- Admin login with token-based authentication
- Manage product categories and suppliers
- Add, edit, delete products with images and stock tracking
- Record stock purchases (Stock In) — stock increases automatically
- Create sales/bills — stock decreases automatically, invoice number generated
- Download PDF invoices with shop branding
- Reports: daily, monthly, profit, low stock, product sales
- Dashboard stats for the home screen

---

## 2. Technology Stack

| Technology | Purpose |
|---|---|
| **Laravel 12** | PHP web framework — handles routing, database, validation, auth |
| **PHP 8.4** | Programming language the backend is written in |
| **MySQL 8** | Relational database — stores all data |
| **Docker** | Runs PHP, MySQL, Nginx in isolated containers |
| **Nginx** | Web server — receives HTTP requests and forwards to PHP |
| **Laravel Sanctum** | Token-based API authentication |
| **DomPDF** | Converts Blade HTML templates to PDF invoices |
| **Composer** | PHP package manager (like npm for Node.js) |

### Why Docker?
Instead of installing PHP, MySQL, and Nginx on your computer, Docker runs each in its own isolated "container." The benefit: anyone can clone this repo and run `docker compose up` — no setup needed.

---

## 3. Project Directory Structure

```
Inventory/
│
├── docker-compose.yml              ← Defines all 4 Docker services
│
├── docker/
│   ├── nginx/
│   │   └── default.conf            ← Nginx web server configuration
│   └── php/
│       ├── Dockerfile              ← PHP 8.4 container build instructions
│       └── entrypoint.sh           ← Runs on container start (migrations, seeding)
│
├── src/                            ← The entire Laravel application
│   │
│   ├── app/
│   │   ├── Http/
│   │   │   └── Controllers/
│   │   │       └── Api/            ← All API controllers live here
│   │   │           ├── AuthController.php
│   │   │           ├── CategoryController.php
│   │   │           ├── SupplierController.php
│   │   │           ├── ProductController.php
│   │   │           ├── PurchaseController.php
│   │   │           ├── SaleController.php
│   │   │           ├── InvoiceController.php
│   │   │           ├── ReportController.php
│   │   │           ├── DashboardController.php
│   │   │           └── SettingController.php
│   │   │
│   │   └── Models/                 ← Eloquent models (one per database table)
│   │       ├── User.php
│   │       ├── Category.php
│   │       ├── Supplier.php
│   │       ├── Product.php
│   │       ├── Purchase.php
│   │       ├── PurchaseItem.php
│   │       ├── Sale.php
│   │       ├── SaleItem.php
│   │       └── Setting.php
│   │
│   ├── bootstrap/
│   │   └── app.php                 ← App configuration + global error handlers
│   │
│   ├── config/                     ← Laravel configuration files
│   │   ├── app.php                 ← App name, timezone, debug mode
│   │   ├── database.php            ← Database connection settings
│   │   ├── sanctum.php             ← Token authentication settings
│   │   └── filesystems.php        ← File storage settings
│   │
│   ├── database/
│   │   ├── migrations/             ← Each file creates one database table
│   │   │   ├── ..._create_users_table.php
│   │   │   ├── ..._create_categories_table.php
│   │   │   ├── ..._create_suppliers_table.php
│   │   │   ├── ..._create_products_table.php
│   │   │   ├── ..._create_product_supplier_table.php
│   │   │   ├── ..._create_purchases_table.php
│   │   │   ├── ..._create_purchase_items_table.php
│   │   │   ├── ..._create_sales_table.php
│   │   │   ├── ..._create_sale_items_table.php
│   │   │   ├── ..._create_settings_table.php
│   │   │   └── ..._create_personal_access_tokens_table.php
│   │   │
│   │   └── seeders/                ← Pre-fills database with default data
│   │       ├── DatabaseSeeder.php  ← Entry point, calls other seeders
│   │       ├── AdminSeeder.php     ← Creates admin@inventory.com account
│   │       └── SettingsSeeder.php  ← Creates default shop settings
│   │
│   ├── resources/
│   │   └── views/
│   │       └── invoices/
│   │           └── sale.blade.php  ← HTML template rendered into PDF
│   │
│   ├── routes/
│   │   └── api.php                 ← All 41 API endpoint definitions
│   │
│   ├── storage/
│   │   └── app/public/             ← Uploaded images stored here
│   │       ├── products/           ← Product images
│   │       └── logos/              ← Shop logo
│   │
│   └── .env                        ← Environment variables (DB credentials, etc.)
│
├── Inventory-API.postman_collection.json   ← Import into Postman to test
└── Inventory-API.postman_environment.json ← Postman environment variables
```

---

## 4. Docker

### The 4 Containers

```
docker-compose.yml
│
├── php (inventory_php)
│   └── Runs PHP-FPM 8.4 + Laravel application
│       Port: 9000 (internal only, Nginx talks to it)
│
├── nginx (inventory_nginx)
│   └── Web server — receives all HTTP requests
│       Port: 8000 → 80 (you access: http://localhost:8000)
│
├── mysql (inventory_mysql)
│   └── Database server
│       Port: 3307 → 3306 (3306 reserved for local MySQL)
│
└── phpmyadmin (inventory_phpmyadmin)
    └── Database GUI in your browser
        Port: 8080 → 80 (you access: http://localhost:8080)
```

### How a Request Flows Through Docker

```
Your Browser / Postman
        │
        │ HTTP Request to http://localhost:8000/api/products
        ▼
   [ Nginx :8000 ]
        │
        │ Forwards PHP requests to PHP-FPM
        ▼
   [ PHP-FPM :9000 ]
        │
        │ Laravel processes the request
        │ Queries the database
        ▼
   [ MySQL :3306 ]
        │
        │ Returns data
        ▼
   [ PHP-FPM ] → JSON Response → [ Nginx ] → You
```

### The `entrypoint.sh` Script

When the PHP container starts, this script runs automatically:
1. Waits for MySQL to be ready (retries every 3 seconds)
2. Runs `php artisan migrate` — creates all database tables
3. Runs `php artisan db:seed` — creates admin user and default settings
4. Creates storage symlink — makes uploaded images accessible via URL
5. Starts PHP-FPM

### Commands

```bash
# Start everything
docker compose up -d

# Stop everything
docker compose down

# Rebuild after code changes
docker compose build php && docker compose up -d php

# View PHP logs (errors, migrations)
docker logs inventory_php

# Run artisan commands inside the container
docker exec inventory_php php artisan route:list
docker exec inventory_php php artisan tinker
```

---

## 5. Database Schema

### Entity Relationship Overview

```
users              ← Admin account
settings           ← Shop configuration (1 row)

categories ──────< products >──────── suppliers
                      │                   │
                      │                   │
               purchase_items         purchases
               (what was bought)      (stock-in event)

                   products
                      │
                  sale_items
                  (what was sold)
                      │
                    sales
                  (billing event)
```

### Table Definitions

#### `users`
| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| name | string | Admin name |
| email | string unique | Login email |
| password | string | Bcrypt hashed |
| created_at | timestamp | |
| updated_at | timestamp | |

#### `categories`
| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| name | string unique | Category name (e.g. "Electronics") |
| description | text nullable | Optional description |

#### `suppliers`
| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| name | string | Supplier/company name |
| contact_number | string nullable | Phone number |
| address | text nullable | Full address |
| email | string nullable | Email address |

#### `products`
| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| category_id | bigint FK nullable | Links to categories (null if deleted) |
| name | string | Product name |
| sku | string unique nullable | Stock Keeping Unit code |
| barcode | string nullable | Barcode number |
| cost_price | decimal(10,2) | What you paid per unit |
| selling_price | decimal(10,2) | What you charge customers |
| stock_quantity | integer | Current units in stock |
| min_stock_alert | integer | Alert when stock ≤ this value |
| image | string nullable | File path to uploaded image |
| description | text nullable | Product description |

#### `product_supplier` (Pivot Table)
| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| product_id | bigint FK | Links to products |
| supplier_id | bigint FK | Links to suppliers |

> **What is a pivot table?** This table links products to suppliers. One product can come from many suppliers. One supplier can supply many products. This is called a "many-to-many" relationship.

#### `purchases`
| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| supplier_id | bigint FK nullable | Who you bought from |
| reference_number | string unique | Auto-generated (e.g. PO-2026-00001) |
| purchase_date | date | When you bought it |
| total_amount | decimal(10,2) | Sum of all items |
| notes | text nullable | Optional notes |

#### `purchase_items`
| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| purchase_id | bigint FK | Links to purchases |
| product_id | bigint FK | Which product was bought |
| quantity | integer | How many units |
| unit_price | decimal(10,2) | Cost per unit at purchase time |
| total_price | decimal(10,2) | quantity × unit_price |

#### `sales`
| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| invoice_number | string unique | Auto-generated (e.g. INV-2026-00001) |
| sale_date | date | Date of transaction |
| subtotal | decimal(10,2) | Sum of items before discount/VAT |
| discount_amount | decimal(10,2) | Rs. amount discounted |
| vat_rate | decimal(5,2) | VAT % applied (e.g. 13.00) |
| vat_amount | decimal(10,2) | Calculated VAT in Rs. |
| total_amount | decimal(10,2) | Final amount customer pays |
| payment_method | string | 'cash' or 'online' |
| customer_name | string nullable | Optional customer name |
| notes | text nullable | Optional notes |

#### `sale_items`
| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| sale_id | bigint FK | Links to sales |
| product_id | bigint FK | Which product was sold |
| product_name | string | **Snapshot** of product name at sale time |
| quantity | integer | How many units sold |
| unit_price | decimal(10,2) | Selling price at sale time |
| total_price | decimal(10,2) | quantity × unit_price |

> **Why `product_name` is a snapshot:** If you rename a product later, old invoices still show the original name. This is correct accounting practice.

#### `settings`
| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Always 1 (single row) |
| shop_name | string | Appears on PDF invoices |
| shop_address | text nullable | Appears on PDF invoices |
| shop_phone | string nullable | Appears on PDF invoices |
| shop_email | string nullable | |
| shop_logo | string nullable | Path to uploaded logo |
| default_vat_rate | decimal(5,2) | Nepal standard = 13.00 |
| currency_symbol | string | Default: "Rs." |
| invoice_prefix | string | Default: "INV" |
| purchase_prefix | string | Default: "PO" |

---

## 6. Laravel Concepts Used

### Routing (`routes/api.php`)
Defines URL patterns and maps them to controller methods.

```php
Route::apiResource('products', ProductController::class);
// This one line creates 5 routes:
// GET    /api/products           → index()   (list all)
// POST   /api/products           → store()   (create)
// GET    /api/products/{id}      → show()    (get one)
// PUT    /api/products/{id}      → update()  (edit)
// DELETE /api/products/{id}      → destroy() (delete)
```

### Controllers (`app/Http/Controllers/Api/`)
Handle the logic for each request. Each controller manages one resource.

```
AuthController      → login, logout, change-password, me
CategoryController  → CRUD for categories
SupplierController  → CRUD for suppliers
ProductController   → CRUD for products + image upload
PurchaseController  → CRUD for purchases + stock increment
SaleController      → CRUD for sales + stock decrement
InvoiceController   → view / download PDF invoice
ReportController    → daily, monthly, products, low-stock, profit
DashboardController → summary stats
SettingController   → view / update shop settings + logo upload
```

### Models (`app/Models/`)
Each model represents one database table. Models define:
- `$fillable` — which columns can be mass-assigned
- `$casts` — automatic type conversion
- Relationships — how models connect to each other

**Relationship types used:**
| Relationship | Meaning | Example |
|---|---|---|
| `hasMany` | One record has many children | Category has many Products |
| `belongsTo` | Many records belong to one parent | Product belongs to Category |
| `belongsToMany` | Many-to-many through pivot | Product has many Suppliers |

### Migrations (`database/migrations/`)
Each file creates or modifies a database table. Running `php artisan migrate` executes them in timestamp order. This is how the database schema is version-controlled.

### Seeders (`database/seeders/`)
Pre-fill the database with default data. `AdminSeeder` creates the admin account. `SettingsSeeder` creates the default shop settings row.

### Sanctum (Token Authentication)
When you login, Laravel creates a token (a long random string) and stores it in the `personal_access_tokens` table. You send this token with every request in the `Authorization: Bearer <token>` header. Laravel verifies it and identifies who you are.

### DB Transactions (`DB::transaction()`)
Used in Purchase and Sale creation. If anything fails inside the transaction block, ALL database changes are rolled back — nothing is partially saved.

```php
DB::transaction(function () {
    // 1. Create purchase record
    // 2. Create each purchase item
    // 3. Increase product stock
    // If step 3 fails, steps 1 and 2 are undone
});
```

### Route Model Binding
When a controller method type-hints a Model, Laravel automatically fetches it from the database using the ID in the URL. If the record doesn't exist, it throws a `ModelNotFoundException` (which we catch and return a clean 404 JSON).

```php
// Laravel sees {product} in the URL and fetches it automatically
public function show(Product $product): JsonResponse
{
    return response()->json($product);
}
```

### Validation
Every controller validates incoming request data before processing. If validation fails, Laravel automatically returns a 422 JSON response with field-level error messages.

```php
$request->validate([
    'name'          => 'required|string|max:255',
    'selling_price' => 'required|numeric|min:0',
]);
```

---

## 7. Authentication System

**Technology:** Laravel Sanctum (token-based, stateless)

### Flow

```
1. POST /api/login  { email, password }
        │
        ▼
   Laravel checks credentials
        │
        ├── Wrong → 422 "The provided credentials are incorrect."
        │
        └── Correct → Creates token in personal_access_tokens table
                        Returns: { token: "1|abc123...", user: {...} }

2. All other requests:
   Header: Authorization: Bearer 1|abc123...
        │
        ▼
   Laravel looks up token in DB
        │
        ├── Not found / expired → 401 "Unauthenticated"
        └── Valid → Request proceeds, $request->user() returns the admin
```

### Token Storage (Frontend)
Store the token in:
- **localStorage** — simple, works for web apps
- **sessionStorage** — cleared when browser closes
- **HttpOnly cookie** — most secure (recommended for production)

---

## 8. API Modules

### All 41 Endpoints

| Method | URL | Auth | Description |
|--------|-----|------|-------------|
| POST | `/api/login` | No | Get token |
| POST | `/api/logout` | Yes | Invalidate token |
| GET | `/api/me` | Yes | Get logged-in user |
| POST | `/api/change-password` | Yes | Change password |
| GET | `/api/dashboard` | Yes | Stats overview |
| GET | `/api/settings` | Yes | Get shop settings |
| PUT | `/api/settings` | Yes | Update shop settings |
| POST | `/api/settings/logo` | Yes | Upload shop logo |
| GET | `/api/categories` | Yes | List categories |
| POST | `/api/categories` | Yes | Create category |
| GET | `/api/categories/{id}` | Yes | Get one category |
| PUT | `/api/categories/{id}` | Yes | Update category |
| DELETE | `/api/categories/{id}` | Yes | Delete category |
| GET | `/api/suppliers` | Yes | List suppliers |
| POST | `/api/suppliers` | Yes | Create supplier |
| GET | `/api/suppliers/{id}` | Yes | Get one supplier |
| PUT | `/api/suppliers/{id}` | Yes | Update supplier |
| DELETE | `/api/suppliers/{id}` | Yes | Delete supplier |
| GET | `/api/products` | Yes | List products |
| POST | `/api/products` | Yes | Create product |
| GET | `/api/products/{id}` | Yes | Get one product |
| PUT | `/api/products/{id}` | Yes | Update product |
| DELETE | `/api/products/{id}` | Yes | Delete product |
| POST | `/api/products/{id}/image` | Yes | Upload product image |
| GET | `/api/purchases` | Yes | List purchases |
| POST | `/api/purchases` | Yes | Create purchase (stock in) |
| GET | `/api/purchases/{id}` | Yes | Get one purchase |
| PUT | `/api/purchases/{id}` | Yes | Update purchase |
| DELETE | `/api/purchases/{id}` | Yes | Delete purchase (reverses stock) |
| GET | `/api/sales` | Yes | List sales |
| POST | `/api/sales` | Yes | Create sale (billing) |
| GET | `/api/sales/{id}` | Yes | Get one sale |
| PUT | `/api/sales/{id}` | Yes | Update sale |
| DELETE | `/api/sales/{id}` | Yes | Cancel sale (restores stock) |
| GET | `/api/sales/{id}/invoice` | Yes | Invoice data (JSON) |
| GET | `/api/sales/{id}/invoice/download` | Yes | Download PDF |
| GET | `/api/reports/daily` | Yes | Daily report |
| GET | `/api/reports/monthly` | Yes | Monthly report |
| GET | `/api/reports/products` | Yes | Product sales report |
| GET | `/api/reports/low-stock` | Yes | Low stock report |
| GET | `/api/reports/profit` | Yes | Profit report |

---

## 9. Error Handling

All errors return consistent JSON. Defined in `src/bootstrap/app.php`.

| Scenario | HTTP Status | Response |
|---|---|---|
| No token sent | 401 | `{ "message": "Unauthenticated. Please login to get a token." }` |
| Record not found | 404 | `{ "message": "Product not found." }` |
| Route doesn't exist | 404 | `{ "message": "The requested endpoint does not exist." }` |
| Wrong HTTP method | 405 | `{ "message": "HTTP method not allowed for this endpoint." }` |
| Validation fails | 422 | `{ "message": "Validation failed.", "errors": { "name": ["required"] } }` |
| Server error | 500 | `{ "message": "..." }` (hides details in production) |

---

## 10. How to Run

### Prerequisites
- Docker Desktop installed and running

### First Time Setup

```bash
# Clone or navigate to the project folder
cd /path/to/Inventory

# Build images and start all containers
docker compose up --build -d

# Watch the startup logs (migrations, seeding)
docker logs -f inventory_php
```

When you see `🚀 Starting PHP-FPM...` — the app is ready.

### Access Points

| Service | URL |
|---------|-----|
| API | http://localhost:8000/api |
| phpMyAdmin | http://localhost:8080 |

### Stop / Restart

```bash
docker compose down          # Stop all containers
docker compose up -d         # Start again (no rebuild)
docker compose restart php   # Restart only PHP container
```

### Reset Database (start fresh)

```bash
docker exec inventory_mysql mysql -uroot -prootpassword \
  -e "DROP DATABASE inventory_db; CREATE DATABASE inventory_db;"
docker compose restart php
```

---

## 11. Default Credentials

| Item | Value |
|------|-------|
| Admin Email | admin@inventory.com |
| Admin Password | password123 |
| phpMyAdmin User | root |
| phpMyAdmin Password | rootpassword |
| MySQL Port (external) | 3307 |
| MySQL Database | inventory_db |

> **Change the admin password** after first login using `POST /api/change-password`.
