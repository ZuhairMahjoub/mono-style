# Mono Style backend

Laravel exposes the API under `/api`. Send `Accept: application/json` and use a Sanctum bearer token for authenticated requests. Existing route paths are listed by `php artisan route:list --path=api`.

## Where to make changes

- AuthController handles registration and tokens. UserController handles accounts. CategoryController handles the category tree.
- CatalogController serves approved products. ProductController handles seller changes. ProductModerationController handles admin review.
- OrderStoreRequest and OrderUpdateRequest validate input. OrderPolicy controls access to existing orders.
- OrderService owns transactions and locking. OrderQuote calculates snapshots, quantities and totals from validated lines and locked products. Keep pricing rules here. Never use prices from the client.
- Throw an exception inside a failed transaction so Laravel rolls back stock and order changes. Returning a response from the transaction commits it.

## Public catalog

Use `GET /api/products?page=1&per_page=12&q=shirt` or `GET /api/products/category/3?page=1`. Page size ranges from 1 to 60. Results are ordered by descending ID. Read `data.items`, `data.count` (current page), `meta.page` and `meta.has_more`. The default is now 12 products. Always follow `meta.has_more` when you need the rest.

## Pagination and resources

The following lists use page numbers starting at 1. Supply `per_page` from 1 to 60. The metadata includes `page`, `per_page` and `has_more`. The catalog and admin lists now return a bounded first page even when callers omit both parameters.

| Path under /api | Items | Default size |
| --- | --- | --- |
| products, products/category/{category_id} | data.items | 12 |
| admin/products/all | data.items | 20 |
| admin/products/pending | data | 20 |
| account | users | 20 |
| orders, orders/all | orders | 20 |

The account response keeps `total_users` across pages. Product, category, user, order and item resources select response fields explicitly. Public catalog images use absolute URLs. Seller responses preserve the stored image path in `image` and include `image_url`. Sending an empty `extra_categories` array removes secondary category links. Omitting it leaves them unchanged.

## Errors and limits

API errors include `status`, `code` and `message`. Validation errors add field details under `errors`. A 429 response includes the `Retry-After` header in seconds.

| Action | Requests per minute | Key |
| --- | ---: | --- |
| Login | 10 | IP |
| Registration | 5 | IP |
| Create order | 20 | Authenticated account |

Password changes revoke the account's existing bearer tokens. Sign in again to continue. Login and registration limits include unsuccessful attempts.

## Orders

All routes under `/api/orders` require `auth:sanctum`. Guests can browse approved products and categories. To buy, create an account if needed via `POST /api/register`, then sign in via `POST /api/login`. Registration alone does not issue a token.

Use the token returned by login to submit a cart. Replace the sample product ID with an approved product in stock.

```http
POST /api/orders HTTP/1.1
Accept: application/json
Content-Type: application/json
Authorization: Bearer <token>

{"products":[{"id":7,"quantity":2}]}
```

The server derives ownership from the authenticated user. Send only product IDs and quantities. A name, email or supplied user ID cannot authorize a purchase. Without valid authentication, a JSON request returns HTTP 401 before cart validation. No order or order items are created and stock stays unchanged.

A successful checkout returns `order` with its items and a top-level `total_price`. Insufficient stock returns HTTP 400 with `available_stock`. Unapproved products return 403. Validation errors return 422. An authorized buyer or admin can replace all lines via `PUT /api/orders/{order}` or cancel via `DELETE /api/orders/{order}`.

Only admins can list all current orders or inspect archived orders. Order creation and replacement accept 1 to 100 lines. Buyers can retrieve their own order with its current items via `GET /api/orders/{order}`.

## Local setup

Use a separate local database configured in `.env`. Inspect pending migrations with `php artisan migrate:status` before applying them with `php artisan migrate`. The 2026_12_15 migration adds composite indexes for product status and category, active orders and order items. It does not backfill order data.

For local mail testing use these settings in your local environment.

```dotenv
QUEUE_CONNECTION=database
MAIL_MAILER=log
CACHE_STORE=database
```

Registration emits `AccountRegistered`. Laravel discovers `WelcomeNewUser`, which dispatches `SendWelcomeEmail` after commit. The job reloads the account by ID, skips deleted users and allows three attempts with delays of 10 and 60 seconds. A successful registration means the account exists. Mail delivery happens separately.

Run `php artisan queue:work database --stop-when-empty` to drain pending jobs locally. For continuous local processing use `php artisan queue:work database` and stop it with Ctrl+C. Inspect failed jobs using `php artisan queue:failed`. With the log mailer, review the local Laravel log instead of an inbox.

## Tests

Check guest access by requesting a public product, then submitting a cart without a token. Expect 200 for the approved product and 401 for checkout. Repeat checkout with a valid token and verify the owner and stock change. See [the Arabic workflow checklist](mono-style-workflow-ar.pdf).

Run `php artisan test`. StorefrontTest uses RefreshDatabase, which can drop all tables. It runs only with an in-memory database or explicit opt-in. For MySQL, configure a dedicated disposable database in .env.testing, clear any cached configuration, verify the resolved connection and then run `MONO_TEST_DATABASE=isolated php artisan test`. Never use the development or production database.
