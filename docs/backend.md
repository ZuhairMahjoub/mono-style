# Mono Style backend

Laravel exposes the API under `/api`. Send `Accept: application/json` and use a Sanctum bearer token for authenticated requests. Existing route paths are listed by `php artisan route:list --path=api`.

## Where to make changes

- AuthController handles registration and tokens. UserController handles accounts. CategoryController handles the category tree.
- CatalogController serves approved products. ProductController handles seller changes. ProductModerationController handles admin review.
- OrderStoreRequest and OrderUpdateRequest validate input. OrderPolicy controls access to existing orders.
- OrderService owns transactions and locking. OrderQuote calculates snapshots, quantities and totals from validated lines and locked products. Keep pricing rules here. Never use prices from the client.
- Throw an exception inside a failed transaction so Laravel rolls back stock and order changes. Returning a response from the transaction commits it.

## Public catalog

Use `GET /api/products?page=1&per_page=12&q=shirt` or `GET /api/products/category/3?page=1`. Page size ranges from 1 to 60. Results are ordered by descending ID. Read `data.items`, `data.count` (current page), `meta.page` and `meta.has_more`. Omitting both pagination parameters keeps the legacy unbounded response.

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

Only admins can list all current orders or inspect archived orders. Buyers can retrieve their own order by ID via `GET /api/orders/{order}`.

## Tests

Check guest access by requesting a public product, then submitting a cart without a token. Expect 200 for the approved product and 401 for checkout. Repeat checkout with a valid token and verify the owner and stock change. See [the Arabic workflow checklist](mono-style-workflow-ar.pdf).

Run `php artisan test`. StorefrontTest uses RefreshDatabase, which can drop all tables. It runs only with an in-memory database or explicit opt-in. For MySQL, configure a dedicated disposable database in .env.testing, clear any cached configuration, verify the resolved connection and then run `MONO_TEST_DATABASE=isolated php artisan test --filter=StorefrontTest`. Never use the development or production database.
