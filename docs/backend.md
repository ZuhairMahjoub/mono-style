# Mono Style backend

Laravel exposes the API under `/api`. Send `Accept: application/json` and use a Sanctum bearer token for authenticated requests. Existing route paths are listed by `php artisan route:list --path=api`.

## Where to make changes

- AuthController handles registration and tokens. UserController handles accounts. CategoryController handles the category tree.
- CatalogController serves approved products. ProductController handles seller changes. ProductModerationController handles admin review.
- OrderStoreRequest and OrderUpdateRequest validate input. OrderPolicy controls access to existing orders.
- OrderService owns transactions and locking. OrderQuote calculates snapshots, quantities and totals from validated lines and locked products. Keep pricing rules here. Never use prices from the client.
- Throw an exception inside a failed transaction so Laravel rolls back stock and order changes. Returning a response from the transaction commits it.

## Catalog

Use `GET /api/products?page=1&per_page=12&q=shirt` or `GET /api/products/category/3?page=1`. Page size ranges from 1 to 60. Results are ordered by descending ID. Read `data.items`, `data.count` (current page), `meta.page` and `meta.has_more`. Omitting both pagination parameters keeps the legacy unbounded response.

## Orders

Send JSON to `POST /api/orders`. Authenticated buyers can omit guest details.

```json
{
  "customer_name": "Guest",
  "customer_email": "guest@example.com",
  "products": [{"id": 7, "quantity": 2}]
}
```

A successful checkout returns `order` with its items and a top-level `total_price`. Insufficient stock returns HTTP 400 with `available_stock`. Unapproved products return 403. Validation errors return 422. An authorized buyer or admin can replace all lines via `PUT /api/orders/{order}` or cancel via `DELETE /api/orders/{order}`.

## Tests

Run `php artisan test`. StorefrontTest uses RefreshDatabase, which can drop all tables. It runs only with an in-memory database or explicit opt-in. For MySQL, configure a dedicated disposable database in .env.testing, clear any cached configuration, verify the resolved connection and then run `MONO_TEST_DATABASE=isolated php artisan test --filter=StorefrontTest`. Never use the development or production database.
