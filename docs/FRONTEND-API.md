# Inventory System — Frontend API Implementation Guide

> **Who is this for?**
> This guide is written for beginners who are building a frontend (React, Vue, plain HTML/JS, etc.) and want to connect it to the Inventory API. Every concept is explained from scratch. No prior API experience required.

---

## Table of Contents

1. [What is a REST API?](#1-what-is-a-rest-api)
2. [Base URL](#2-base-url)
3. [How HTTP Requests Work](#3-how-http-requests-work)
4. [Authentication (Tokens)](#4-authentication-tokens)
5. [Request & Response Format](#5-request--response-format)
6. [Error Handling](#6-error-handling)
7. [Endpoints Reference](#7-endpoints-reference)
   - [Auth](#auth)
   - [Dashboard](#dashboard)
   - [Settings](#settings)
   - [Categories](#categories)
   - [Suppliers](#suppliers)
   - [Products](#products)
   - [Purchases (Stock In)](#purchases-stock-in)
   - [Sales / Billing](#sales--billing)
   - [Invoices](#invoices)
   - [Reports](#reports)
8. [JavaScript Examples (Fetch API)](#8-javascript-examples-fetch-api)
9. [Axios Examples](#9-axios-examples)
10. [Token Storage Best Practices](#10-token-storage-best-practices)
11. [Quick Reference Table](#11-quick-reference-table)

---

## 1. What is a REST API?

A **REST API** is a way for your frontend (website/app) to talk to a backend (server/database) over the internet using HTTP.

Think of it like a waiter at a restaurant:
- You (the frontend) make a **request** ("I want the menu" or "Give me product ID 5")
- The waiter (the API) goes to the kitchen (database) and comes back with a **response** (the data you asked for)

### HTTP Methods (Verbs)

| Method | Meaning | Example |
|--------|---------|---------|
| `GET` | Read / fetch data | Get list of products |
| `POST` | Create new data | Add a new product |
| `PUT` | Update existing data (full update) | Edit a product |
| `DELETE` | Delete data | Remove a product |

### HTTP Status Codes

| Code | Meaning |
|------|---------|
| `200` | Success — data returned |
| `201` | Created — new record created successfully |
| `204` | No Content — success but nothing to return (e.g., after delete) |
| `401` | Unauthorized — you need to log in first |
| `403` | Forbidden — you don't have permission |
| `404` | Not Found — the item doesn't exist |
| `405` | Method Not Allowed — wrong HTTP verb |
| `422` | Validation Error — your input data was invalid |
| `500` | Server Error — something broke on the server |

---

## 2. Base URL

All API endpoints start with this base URL:

```
http://localhost:8000/api
```

**Example:** To get all products, you call:
```
GET http://localhost:8000/api/products
```

> **Important:** Never hardcode this URL in dozens of places. Store it in one variable or config file and reuse it.

```javascript
// config.js or constants.js
const BASE_URL = 'http://localhost:8000/api';
```

---

## 3. How HTTP Requests Work

Every API request has these parts:

```
METHOD  URL
Headers  (metadata — who you are, what format you're sending)
Body     (only for POST/PUT — the data you're sending)
```

**Example request:**
```
POST http://localhost:8000/api/products
Headers:
  Content-Type: application/json
  Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGc...
Body:
  {
    "name": "Laptop",
    "selling_price": 85000
  }
```

**Example response:**
```
Status: 201 Created
Body:
  {
    "data": {
      "id": 3,
      "name": "Laptop",
      "selling_price": 85000,
      ...
    }
  }
```

---

## 4. Authentication (Tokens)

This API uses **Bearer Token** authentication via Laravel Sanctum.

### How it works (step by step):

```
1. User enters email + password on your login form
2. You send POST /api/login to the API
3. The API checks credentials and returns a TOKEN (a long random string)
4. You STORE this token (in localStorage or a cookie)
5. For EVERY request after login, you send the token in the Authorization header
6. The API reads the token and knows who you are
7. When the user logs out, you DELETE the token
```

### The Authorization Header

Every protected endpoint needs this header:

```
Authorization: Bearer <your-token-here>
```

**Example:**
```
Authorization: Bearer 14|abc123xyz456...
```

> There is a space between `Bearer` and the token. This is required.

### Which endpoints need a token?

| Endpoint | Needs Token? |
|----------|-------------|
| `POST /api/login` | ❌ No (it's how you GET the token) |
| Everything else | ✅ Yes |

---

## 5. Request & Response Format

### Sending data

Always set this header when sending JSON:
```
Content-Type: application/json
```

Always send data as a JSON object in the body.

### Receiving data

All responses are JSON. Success responses look like:

```json
{
  "data": { ... }
}
```

**Paginated list response** (Products, Purchases, Sales):

```json
{
  "current_page": 1,
  "data": [ { ... }, { ... } ],
  "first_page_url": "http://localhost:8000/api/products?page=1",
  "last_page": 3,
  "last_page_url": "http://localhost:8000/api/products?page=3",
  "next_page_url": "http://localhost:8000/api/products?page=2",
  "prev_page_url": null,
  "per_page": 15,
  "total": 45,
  "from": 1,
  "to": 15
}
```

**Non-paginated list response** (Categories, Suppliers — returned in full by default):

```json
[
  { "id": 1, "name": "Electronics", ... },
  { "id": 2, "name": "Clothing", ... }
]
```

### Pagination summary

| Endpoint | Default behavior | Override |
|----------|------------------|---------|
| `GET /products` | Paginated — 15 per page | `?per_page=50` (max 100) |
| `GET /purchases` | Paginated — 15 per page | `?per_page=50` (max 100) |
| `GET /sales` | Paginated — 15 per page | `?per_page=50` (max 100) |
| `GET /categories` | All returned (good for dropdowns) | `?paginate=1&per_page=15` to opt in |
| `GET /suppliers`  | All returned (good for dropdowns) | `?paginate=1&per_page=15` to opt in |

> Use `?page=2` (or check `next_page_url`) to fetch the next page.

---

## 6. Error Handling

All errors return a consistent JSON format:

### 401 — Not logged in
```json
{
  "message": "Unauthenticated. Please login to get a token."
}
```
**What to do:** Redirect user to the login page.

### 404 — Item not found
```json
{
  "message": "Product not found."
}
```
**What to do:** Show "Item not found" message to the user.

### 422 — Validation failed (your input was wrong)
```json
{
  "message": "Validation failed.",
  "errors": {
    "name": ["The name field is required."],
    "selling_price": ["The selling price must be a number."]
  }
}
```
**What to do:** Show the error messages next to the relevant form fields.

### 500 — Server error
```json
{
  "message": "An unexpected server error occurred."
}
```
**What to do:** Show a generic "Something went wrong" message.

### How to handle errors in JavaScript

```javascript
async function apiCall(url, options) {
  try {
    const response = await fetch(url, options);
    const data = await response.json();

    if (!response.ok) {
      // response.ok is true for status 200-299
      if (response.status === 401) {
        // Token expired or missing — redirect to login
        window.location.href = '/login';
        return;
      }
      if (response.status === 422) {
        // Show validation errors
        console.log('Validation errors:', data.errors);
        return data; // Return so the caller can display errors
      }
      throw new Error(data.message || 'Something went wrong');
    }

    return data;
  } catch (error) {
    console.error('API Error:', error.message);
    alert(error.message);
  }
}
```

---

## 7. Endpoints Reference

### Auth

---

#### POST `/api/login`
Log in and get a token.

**Does not require a token.**

**Request Body:**
```json
{
  "email": "admin@inventory.com",
  "password": "password123"
}
```

**Success Response (200):**
```json
{
  "token": "14|abc123xyz456...",
  "user": {
    "id": 1,
    "name": "Admin",
    "email": "admin@inventory.com"
  }
}
```

**Error Response (401):**
```json
{
  "message": "Invalid credentials."
}
```

**What to do on success:**
```javascript
localStorage.setItem('token', data.token);
localStorage.setItem('user', JSON.stringify(data.user));
// Then redirect to dashboard
```

---

#### POST `/api/logout`
Log out and destroy the current token.

**Request:** No body needed.

**Success Response (200):**
```json
{
  "message": "Logged out successfully."
}
```

**What to do:**
```javascript
localStorage.removeItem('token');
localStorage.removeItem('user');
// Then redirect to login page
```

---

#### GET `/api/me`
Get the currently logged-in user's information.

**Success Response (200):**
```json
{
  "id": 1,
  "name": "Admin",
  "email": "admin@inventory.com",
  "created_at": "2026-01-01T00:00:00.000000Z"
}
```

---

#### POST `/api/change-password`
Change the logged-in user's password.

**Request Body:**
```json
{
  "current_password": "password123",
  "password": "newpassword456",
  "password_confirmation": "newpassword456"
}
```

**Success Response (200):**
```json
{
  "message": "Password changed successfully."
}
```

**Error Response (422):**
```json
{
  "message": "Validation failed.",
  "errors": {
    "current_password": ["The current password is incorrect."]
  }
}
```

---

### Dashboard

---

#### GET `/api/dashboard`
Get summary statistics for the dashboard home page.

**Success Response (200):**
```json
{
  "total_products": 45,
  "total_categories": 8,
  "total_suppliers": 12,
  "low_stock_count": 3,
  "today_sales_count": 7,
  "today_sales_total": 25000.00,
  "monthly_sales_total": 185000.00,
  "recent_sales": [
    {
      "id": 23,
      "invoice_number": "INV-2026-00023",
      "total_amount": 3500.00,
      "created_at": "2026-02-24T10:30:00.000000Z"
    }
  ]
}
```

---

### Settings

---

#### GET `/api/settings`
Get shop/business settings.

**Success Response (200):**
```json
{
  "id": 1,
  "shop_name": "My Inventory Shop",
  "address": "Kathmandu, Nepal",
  "phone": "9800000000",
  "email": "shop@example.com",
  "currency": "Rs.",
  "vat_percentage": 13,
  "logo_url": "http://localhost:8000/storage/logos/logo.png"
}
```

---

#### PUT `/api/settings`
Update shop settings.

**Request Body (send only fields you want to update):**
```json
{
  "shop_name": "My Updated Shop",
  "address": "Pokhara, Nepal",
  "phone": "9811111111",
  "email": "new@example.com",
  "vat_percentage": 13
}
```

**Success Response (200):**
```json
{
  "message": "Settings updated.",
  "data": { ... }
}
```

---

#### POST `/api/settings/logo`
Upload a shop logo image.

**Request:** `multipart/form-data` (not JSON — for file uploads)

```
Content-Type: multipart/form-data
Body:
  logo: <image file>
```

> **Note:** For file uploads, do NOT set `Content-Type: application/json`. Use `FormData` in JavaScript.

**JavaScript Example:**
```javascript
const formData = new FormData();
formData.append('logo', fileInput.files[0]);

const response = await fetch(`${BASE_URL}/settings/logo`, {
  method: 'POST',
  headers: {
    'Authorization': `Bearer ${localStorage.getItem('token')}`
    // Do NOT set Content-Type here — browser sets it automatically with boundary
  },
  body: formData
});
```

**Success Response (200):**
```json
{
  "message": "Logo uploaded.",
  "logo_url": "http://localhost:8000/storage/logos/logo_abc123.png"
}
```

---

### Categories

---

#### GET `/api/categories`
Get a list of all categories.

**Success Response (200):**
```json
{
  "data": [
    {
      "id": 1,
      "name": "Electronics",
      "description": "Electronic items and gadgets",
      "created_at": "2026-01-01T00:00:00.000000Z"
    },
    {
      "id": 2,
      "name": "Clothing",
      "description": null,
      "created_at": "2026-01-02T00:00:00.000000Z"
    }
  ]
}
```

---

#### POST `/api/categories`
Create a new category.

**Request Body:**
```json
{
  "name": "Furniture",
  "description": "Tables, chairs, and other furniture"
}
```

> `description` is optional.

**Success Response (201):**
```json
{
  "data": {
    "id": 3,
    "name": "Furniture",
    "description": "Tables, chairs, and other furniture",
    "created_at": "2026-02-24T08:00:00.000000Z"
  }
}
```

---

#### GET `/api/categories/{id}`
Get a single category by its ID.

**URL Example:** `GET /api/categories/3`

**Success Response (200):**
```json
{
  "data": {
    "id": 3,
    "name": "Furniture",
    "description": "Tables, chairs, and other furniture"
  }
}
```

**Error (404):**
```json
{
  "message": "Category not found."
}
```

---

#### PUT `/api/categories/{id}`
Update an existing category.

**URL Example:** `PUT /api/categories/3`

**Request Body:**
```json
{
  "name": "Home Furniture",
  "description": "Updated description"
}
```

**Success Response (200):**
```json
{
  "data": {
    "id": 3,
    "name": "Home Furniture",
    "description": "Updated description"
  }
}
```

---

#### DELETE `/api/categories/{id}`
Delete a category.

**URL Example:** `DELETE /api/categories/3`

**Success Response (200):**
```json
{
  "message": "Category deleted."
}
```

---

### Suppliers

Same CRUD pattern as Categories.

#### GET `/api/suppliers`
**Response includes:**
```json
{
  "data": [
    {
      "id": 1,
      "name": "Tech Distributors Pvt Ltd",
      "contact_person": "Ram Bahadur",
      "phone": "9800000001",
      "email": "supplier@example.com",
      "address": "Birgunj, Nepal"
    }
  ]
}
```

#### POST `/api/suppliers`
**Request Body:**
```json
{
  "name": "New Supplier Co.",
  "contact_person": "Shyam Prasad",
  "phone": "9811111111",
  "email": "newsupp@example.com",
  "address": "Biratnagar, Nepal"
}
```

> All fields except `name` are optional.

#### GET `/api/suppliers/{id}`
#### PUT `/api/suppliers/{id}`
#### DELETE `/api/suppliers/{id}`

Same pattern as categories. Replace `suppliers` in the URL and adjust the body fields.

---

### Products

---

#### GET `/api/products`
Get paginated list of products. Supports search.

**Query Parameters (all optional):**

| Parameter | Type | Description | Example |
|-----------|------|-------------|---------|
| `search` | string | Search by name, SKU, or barcode | `?search=laptop` |
| `category_id` | integer | Filter by category | `?category_id=2` |
| `page` | integer | Page number for pagination | `?page=2` |

**URL Examples:**
```
GET /api/products
GET /api/products?search=laptop
GET /api/products?category_id=1&page=2
```

**Success Response (200):**
```json
{
  "data": [
    {
      "id": 1,
      "name": "HP Laptop 15",
      "sku": "HP-LAP-001",
      "barcode": "1234567890",
      "cost_price": 70000.00,
      "selling_price": 85000.00,
      "stock_quantity": 10,
      "min_stock_alert": 3,
      "image": "http://localhost:8000/storage/products/laptop.jpg",
      "description": "HP Laptop with 8GB RAM",
      "category": {
        "id": 1,
        "name": "Electronics"
      },
      "is_low_stock": false
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 3,
    "per_page": 15,
    "total": 45
  }
}
```

---

#### POST `/api/products`
Create a new product.

**Request Body:**
```json
{
  "name": "Samsung Monitor 24\"",
  "sku": "SAM-MON-24",
  "barcode": "9876543210",
  "category_id": 1,
  "cost_price": 18000,
  "selling_price": 22000,
  "stock_quantity": 5,
  "min_stock_alert": 2,
  "description": "24 inch Full HD monitor"
}
```

**Required fields:** `name`, `selling_price`
**Optional fields:** `sku`, `barcode`, `category_id`, `cost_price`, `stock_quantity`, `min_stock_alert`, `description`

**Success Response (201):**
```json
{
  "data": {
    "id": 5,
    "name": "Samsung Monitor 24\"",
    "sku": "SAM-MON-24",
    ...
  }
}
```

---

#### GET `/api/products/{id}`
Get a single product with full details including category and suppliers.

---

#### PUT `/api/products/{id}`
Update product details. Send only the fields you want to change.

---

#### DELETE `/api/products/{id}`
Delete a product.

---

#### POST `/api/products/{id}/image`
Upload a product image.

**Request:** `multipart/form-data`

```javascript
const formData = new FormData();
formData.append('image', fileInput.files[0]);

await fetch(`${BASE_URL}/products/5/image`, {
  method: 'POST',
  headers: { 'Authorization': `Bearer ${token}` },
  body: formData
});
```

**Success Response (200):**
```json
{
  "message": "Image uploaded.",
  "image_url": "http://localhost:8000/storage/products/image_abc.jpg"
}
```

---

### Purchases (Stock In)

Purchases represent buying stock from suppliers. When you create a purchase, the product stock quantities are automatically increased.

---

#### GET `/api/purchases`
Get all purchase orders.

**Success Response (200):**
```json
{
  "data": [
    {
      "id": 1,
      "reference_number": "PO-2026-00001",
      "supplier": {
        "id": 1,
        "name": "Tech Distributors Pvt Ltd"
      },
      "total_amount": 140000.00,
      "notes": "Urgent order",
      "purchased_at": "2026-02-20T10:00:00.000000Z",
      "items": [
        {
          "product": { "id": 1, "name": "HP Laptop 15" },
          "quantity": 2,
          "unit_price": 70000.00,
          "subtotal": 140000.00
        }
      ]
    }
  ]
}
```

---

#### POST `/api/purchases`
Record a new purchase. **This automatically increases stock for each product.**

**Request Body:**
```json
{
  "supplier_id": 1,
  "notes": "Monthly stock replenishment",
  "purchased_at": "2026-02-24",
  "items": [
    {
      "product_id": 1,
      "quantity": 5,
      "unit_price": 70000
    },
    {
      "product_id": 2,
      "quantity": 10,
      "unit_price": 15000
    }
  ]
}
```

**Required:** `items` (array with at least 1 item), `items[].product_id`, `items[].quantity`, `items[].unit_price`
**Optional:** `supplier_id`, `notes`, `purchased_at` (defaults to today)

**Success Response (201):**
```json
{
  "data": {
    "id": 5,
    "reference_number": "PO-2026-00005",
    "total_amount": 500000.00,
    "items": [ ... ]
  }
}
```

> After this call, Product ID 1's stock increases by 5 and Product ID 2's stock increases by 10.

---

#### GET `/api/purchases/{id}`
Get a single purchase with all items.

---

#### DELETE `/api/purchases/{id}`
Delete a purchase. **This automatically decreases stock (reverses the purchase).**

---

### Sales / Billing

Sales represent selling products to customers. When you create a sale, the product stock is automatically decreased.

---

#### GET `/api/sales`
Get all sales.

**Success Response (200):**
```json
{
  "data": [
    {
      "id": 1,
      "invoice_number": "INV-2026-00001",
      "customer_name": "Hari Prasad",
      "customer_phone": "9800000000",
      "subtotal": 85000.00,
      "discount": 2000.00,
      "vat_amount": 10790.00,
      "total_amount": 93790.00,
      "payment_method": "cash",
      "notes": null,
      "sold_at": "2026-02-24T10:00:00.000000Z",
      "items": [
        {
          "product_name": "HP Laptop 15",
          "quantity": 1,
          "unit_price": 85000.00,
          "subtotal": 85000.00
        }
      ]
    }
  ]
}
```

---

#### POST `/api/sales`
Create a new sale. **This automatically decreases product stock.**

**Request Body:**
```json
{
  "customer_name": "Sita Devi",
  "customer_phone": "9811111111",
  "discount": 500,
  "vat_percentage": 13,
  "payment_method": "cash",
  "notes": "Regular customer",
  "sold_at": "2026-02-24",
  "items": [
    {
      "product_id": 1,
      "quantity": 1,
      "unit_price": 85000
    }
  ]
}
```

**Required:** `items` (array), `items[].product_id`, `items[].quantity`, `items[].unit_price`
**Optional:** `customer_name`, `customer_phone`, `discount` (default 0), `vat_percentage` (default from settings), `payment_method` (cash/card/esewa/khalti), `notes`, `sold_at`

**Success Response (201):**
```json
{
  "data": {
    "id": 7,
    "invoice_number": "INV-2026-00007",
    "total_amount": 96055.00,
    "items": [ ... ]
  }
}
```

**Error — Not enough stock (422):**
```json
{
  "message": "Validation failed.",
  "errors": {
    "items.0.quantity": ["Not enough stock for HP Laptop 15. Available: 2"]
  }
}
```

---

#### GET `/api/sales/{id}`
Get a single sale with all items.

---

#### DELETE `/api/sales/{id}`
Delete a sale. **This automatically restores the stock (reverses the sale).**

---

### Invoices

---

#### GET `/api/sales/{id}/invoice`
View the invoice as HTML in the browser.

**Response:** HTML page (not JSON)

> This is useful for displaying in an `<iframe>` or a new browser tab.

---

#### GET `/api/sales/{id}/invoice/download`
Download the invoice as a PDF file.

**Response:** A downloadable PDF file.

**JavaScript — Open in new tab:**
```javascript
window.open(`${BASE_URL}/sales/7/invoice/download`, '_blank');
```

**JavaScript — Force download:**
```javascript
const response = await fetch(`${BASE_URL}/sales/7/invoice/download`, {
  headers: { 'Authorization': `Bearer ${token}` }
});
const blob = await response.blob();
const url = URL.createObjectURL(blob);
const a = document.createElement('a');
a.href = url;
a.download = 'invoice-INV-2026-00007.pdf';
a.click();
URL.revokeObjectURL(url);
```

---

### Reports

All report endpoints return JSON data you can use to render charts and tables.

---

#### GET `/api/reports/daily`
Sales totals for each day. Use for a bar chart.

**Query Parameters (optional):**
| Parameter | Type | Example |
|-----------|------|---------|
| `month` | integer (1-12) | `?month=2` |
| `year` | integer | `?year=2026` |

**Success Response (200):**
```json
{
  "data": [
    { "date": "2026-02-01", "total_sales": 45000.00, "transaction_count": 3 },
    { "date": "2026-02-02", "total_sales": 0, "transaction_count": 0 },
    { "date": "2026-02-03", "total_sales": 128000.00, "transaction_count": 8 }
  ],
  "period": "February 2026"
}
```

---

#### GET `/api/reports/monthly`
Sales totals grouped by month. Use for a line/area chart showing yearly trend.

**Query Parameters (optional):**
| Parameter | Type | Example |
|-----------|------|---------|
| `year` | integer | `?year=2026` |

**Success Response (200):**
```json
{
  "data": [
    { "month": "January 2026", "total_sales": 450000.00, "transaction_count": 32 },
    { "month": "February 2026", "total_sales": 230000.00, "transaction_count": 18 }
  ]
}
```

---

#### GET `/api/reports/products`
Sales breakdown by product — how much of each product was sold.

**Success Response (200):**
```json
{
  "data": [
    {
      "product_name": "HP Laptop 15",
      "total_quantity_sold": 12,
      "total_revenue": 1020000.00
    },
    {
      "product_name": "Samsung Monitor 24\"",
      "total_quantity_sold": 25,
      "total_revenue": 550000.00
    }
  ]
}
```

---

#### GET `/api/reports/low-stock`
Products that are at or below their minimum stock alert level.

**Success Response (200):**
```json
{
  "data": [
    {
      "id": 3,
      "name": "Keyboard Wireless",
      "sku": "KEY-001",
      "stock_quantity": 1,
      "min_stock_alert": 5,
      "category": { "name": "Accessories" }
    }
  ],
  "count": 1
}
```

> Use this on your dashboard to show a warning badge.

---

#### GET `/api/reports/profit`
Revenue, cost, and gross profit summary.

**Query Parameters (optional):**
| Parameter | Type | Example |
|-----------|------|---------|
| `start_date` | date (YYYY-MM-DD) | `?start_date=2026-01-01` |
| `end_date` | date (YYYY-MM-DD) | `?end_date=2026-02-28` |

**Success Response (200):**
```json
{
  "data": {
    "total_revenue": 850000.00,
    "total_cost": 620000.00,
    "gross_profit": 230000.00,
    "profit_margin_percent": 27.06,
    "period": {
      "start": "2026-01-01",
      "end": "2026-02-28"
    }
  }
}
```

---

## 8. JavaScript Examples (Fetch API)

The browser's built-in `fetch()` function is the most basic way to call an API.

### Helper function (recommended — reuse everywhere)

```javascript
// api.js
const BASE_URL = 'http://localhost:8000/api';

function getToken() {
  return localStorage.getItem('token');
}

async function apiRequest(endpoint, method = 'GET', body = null) {
  const headers = {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  };

  // Add token if we have one
  const token = getToken();
  if (token) {
    headers['Authorization'] = `Bearer ${token}`;
  }

  const options = { method, headers };

  // Add body for POST/PUT requests
  if (body) {
    options.body = JSON.stringify(body);
  }

  const response = await fetch(`${BASE_URL}${endpoint}`, options);
  const data = await response.json();

  if (!response.ok) {
    // Redirect to login if token expired
    if (response.status === 401) {
      localStorage.removeItem('token');
      window.location.href = '/login';
      return;
    }
    // Return error data so the caller can handle it
    return { error: true, status: response.status, ...data };
  }

  return data;
}

// Export shorthand functions
export const api = {
  get:    (url)           => apiRequest(url, 'GET'),
  post:   (url, data)     => apiRequest(url, 'POST', data),
  put:    (url, data)     => apiRequest(url, 'PUT', data),
  delete: (url)           => apiRequest(url, 'DELETE'),
};
```

### Login example

```javascript
import { api } from './api.js';

async function login(email, password) {
  const result = await api.post('/login', { email, password });

  if (result.error) {
    // Show error message
    document.getElementById('error-msg').textContent = result.message;
    return;
  }

  // Save token and redirect
  localStorage.setItem('token', result.token);
  localStorage.setItem('user', JSON.stringify(result.user));
  window.location.href = '/dashboard';
}

// Connect to form
document.getElementById('login-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const email    = document.getElementById('email').value;
  const password = document.getElementById('password').value;
  await login(email, password);
});
```

### Get products example

```javascript
import { api } from './api.js';

async function loadProducts(page = 1, search = '') {
  let url = `/products?page=${page}`;
  if (search) url += `&search=${encodeURIComponent(search)}`;

  const result = await api.get(url);

  if (result.error) {
    console.error('Failed to load products:', result.message);
    return;
  }

  // result.data is the array of products
  // result.meta has pagination info
  displayProducts(result.data);
  renderPagination(result.meta);
}

function displayProducts(products) {
  const container = document.getElementById('products-list');
  container.innerHTML = products.map(product => `
    <div class="product-card">
      <img src="${product.image || '/images/placeholder.png'}" alt="${product.name}">
      <h3>${product.name}</h3>
      <p>SKU: ${product.sku}</p>
      <p>Price: Rs. ${product.selling_price.toLocaleString()}</p>
      <p>Stock: ${product.stock_quantity} ${product.is_low_stock ? '⚠️ LOW' : ''}</p>
    </div>
  `).join('');
}
```

### Create a sale example

```javascript
import { api } from './api.js';

async function createSale(saleData) {
  const result = await api.post('/sales', saleData);

  if (result.error) {
    if (result.status === 422) {
      // Show validation errors next to form fields
      Object.entries(result.errors).forEach(([field, messages]) => {
        const errorEl = document.getElementById(`error-${field}`);
        if (errorEl) errorEl.textContent = messages[0];
      });
    } else {
      alert(result.message);
    }
    return;
  }

  // Sale created! Show invoice or redirect
  alert(`Sale created! Invoice: ${result.data.invoice_number}`);
  window.location.href = `/sales/${result.data.id}`;
}

// Example usage
createSale({
  customer_name: 'Hari Prasad',
  payment_method: 'cash',
  items: [
    { product_id: 1, quantity: 2, unit_price: 85000 }
  ]
});
```

---

## 9. Axios Examples

If you prefer `axios` (a popular HTTP library), here's how to use it:

### Install axios

```bash
npm install axios
```

### Setup axios instance

```javascript
// axios-instance.js
import axios from 'axios';

const api = axios.create({
  baseURL: 'http://localhost:8000/api',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  }
});

// Automatically attach token to every request
api.interceptors.request.use(config => {
  const token = localStorage.getItem('token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

// Automatically handle 401 errors globally
api.interceptors.response.use(
  response => response.data,   // Return just the data
  error => {
    if (error.response?.status === 401) {
      localStorage.removeItem('token');
      window.location.href = '/login';
    }
    return Promise.reject(error.response?.data);
  }
);

export default api;
```

### Using axios

```javascript
import api from './axios-instance.js';

// Login
const { token, user } = await api.post('/login', { email, password });
localStorage.setItem('token', token);

// Get products
const { data: products, meta } = await api.get('/products?page=1');

// Create product
const { data: newProduct } = await api.post('/products', {
  name: 'New Product',
  selling_price: 5000,
  category_id: 1
});

// Update product
const { data: updated } = await api.put('/products/5', { selling_price: 5500 });

// Delete product
await api.delete('/products/5');

// Handle validation errors
try {
  await api.post('/products', { name: '' }); // Missing required fields
} catch (errorData) {
  console.log(errorData.errors); // { name: ['The name field is required.'] }
}
```

---

## 10. Token Storage Best Practices

### Where to store the token

| Method | Pros | Cons |
|--------|------|------|
| `localStorage` | Simple, survives page refresh | Accessible to JS (XSS risk) |
| `sessionStorage` | Cleared when tab closes | Lost on refresh |
| `httpOnly Cookie` | Most secure (JS cannot read it) | Requires backend CORS cookie config |

**For learning projects:** `localStorage` is fine.
**For production:** Use `httpOnly` cookies or a secure state manager.

### Checking if user is logged in

```javascript
function isLoggedIn() {
  return !!localStorage.getItem('token');
}

// Protect routes — add this at the top of pages that need auth
if (!isLoggedIn()) {
  window.location.href = '/login';
}
```

### Auto-logout on token expiry

Tokens can expire or be revoked (e.g., after `POST /logout`). When the server returns 401, always redirect to login:

```javascript
// This is already handled in the api helper function above
if (response.status === 401) {
  localStorage.removeItem('token');
  window.location.href = '/login';
}
```

---

## 11. Quick Reference Table

### All 41 Endpoints

| # | Method | Endpoint | Auth | Description |
|---|--------|----------|------|-------------|
| 1 | POST | `/api/login` | ❌ | Login, get token |
| 2 | POST | `/api/logout` | ✅ | Logout, destroy token |
| 3 | GET | `/api/me` | ✅ | Get current user info |
| 4 | POST | `/api/change-password` | ✅ | Change password |
| 5 | GET | `/api/dashboard` | ✅ | Dashboard stats |
| 6 | GET | `/api/settings` | ✅ | Get shop settings |
| 7 | PUT | `/api/settings` | ✅ | Update shop settings |
| 8 | POST | `/api/settings/logo` | ✅ | Upload shop logo |
| 9 | GET | `/api/categories` | ✅ | List all categories |
| 10 | POST | `/api/categories` | ✅ | Create category |
| 11 | GET | `/api/categories/{id}` | ✅ | Get one category |
| 12 | PUT | `/api/categories/{id}` | ✅ | Update category |
| 13 | DELETE | `/api/categories/{id}` | ✅ | Delete category |
| 14 | GET | `/api/suppliers` | ✅ | List all suppliers |
| 15 | POST | `/api/suppliers` | ✅ | Create supplier |
| 16 | GET | `/api/suppliers/{id}` | ✅ | Get one supplier |
| 17 | PUT | `/api/suppliers/{id}` | ✅ | Update supplier |
| 18 | DELETE | `/api/suppliers/{id}` | ✅ | Delete supplier |
| 19 | GET | `/api/products` | ✅ | List products (paginated, searchable) |
| 20 | POST | `/api/products` | ✅ | Create product |
| 21 | GET | `/api/products/{id}` | ✅ | Get one product |
| 22 | PUT | `/api/products/{id}` | ✅ | Update product |
| 23 | DELETE | `/api/products/{id}` | ✅ | Delete product |
| 24 | POST | `/api/products/{id}/image` | ✅ | Upload product image |
| 25 | GET | `/api/purchases` | ✅ | List all purchases |
| 26 | POST | `/api/purchases` | ✅ | Create purchase (increases stock) |
| 27 | GET | `/api/purchases/{id}` | ✅ | Get one purchase |
| 28 | PUT | `/api/purchases/{id}` | ✅ | Update purchase |
| 29 | DELETE | `/api/purchases/{id}` | ✅ | Delete purchase (decreases stock) |
| 30 | GET | `/api/sales` | ✅ | List all sales |
| 31 | POST | `/api/sales` | ✅ | Create sale (decreases stock) |
| 32 | GET | `/api/sales/{id}` | ✅ | Get one sale |
| 33 | PUT | `/api/sales/{id}` | ✅ | Update sale |
| 34 | DELETE | `/api/sales/{id}` | ✅ | Delete sale (restores stock) |
| 35 | GET | `/api/sales/{id}/invoice` | ✅ | View invoice as HTML |
| 36 | GET | `/api/sales/{id}/invoice/download` | ✅ | Download invoice as PDF |
| 37 | GET | `/api/reports/daily` | ✅ | Daily sales report |
| 38 | GET | `/api/reports/monthly` | ✅ | Monthly sales report |
| 39 | GET | `/api/reports/products` | ✅ | Sales by product report |
| 40 | GET | `/api/reports/low-stock` | ✅ | Low stock alert list |
| 41 | GET | `/api/reports/profit` | ✅ | Profit & revenue report |

---

### Request Headers Summary

```
For JSON requests (most endpoints):
  Content-Type: application/json
  Accept: application/json
  Authorization: Bearer <your-token>

For file upload requests (image/logo):
  Accept: application/json
  Authorization: Bearer <your-token>
  (Do NOT set Content-Type — the browser sets it with boundary)
```

---

### Default Credentials

```
URL:      http://localhost:8000
Email:    admin@inventory.com
Password: password123
```

---

*This document covers the complete Inventory System API. For backend/project architecture details, see [PROJECT.md](PROJECT.md).*
