# Mono Style · Laravel API

Guests can browse categories, search the catalog and view approved products. **Checkout requires sign-in.** All order routes use Laravel Sanctum.

[Backend guide](docs/backend.md) · [دليل رحلة المستخدم وقائمة التحقق بالعربية](docs/mono-style-workflow-ar.pdf)

## Local development

See [local database and queue setup](docs/backend.md#local-setup) before running the worker. Use a disposable database for the [integration tests](docs/backend.md#tests). Catalog calls default to 12 items, and admin lists default to 20. Check `meta.has_more` before requesting another page.

## From browsing to checkout

1. Browse with `GET /api/products` and inspect a product with `GET /api/product/{product_id}`.
2. New users register via `POST /api/register`. Sign in with `POST /api/login` to obtain a bearer token.
3. Send product IDs and quantities to `POST /api/orders` with `Authorization: Bearer <token>` and `Accept: application/json`. Unauthenticated JSON requests return **401** without creating an order or changing inventory.
4. Save the returned order ID. The owner or an administrator can view, replace or cancel the order at `/api/orders/{order}` using GET, PUT or DELETE.
5. Sign out via `POST /api/logout` to revoke the current bearer token.

## How the backend works

- **Accounts** — `AuthController` handles registration and tokens. The registration event queues a welcome email. `UserController` manages accounts. `UserPolicy` checks access.
- **Catalog** — `CategoryController` handles category navigation. `CatalogController` lists approved products and supports search and pagination.
- **Selling** — `ProductController` handles product submissions, images and edits. New products stay pending until an administrator reviews them through `ProductModerationController`.
- **Orders** — `OrderStoreRequest` and `OrderUpdateRequest` validate product IDs and quantities. `OrderController` delegates writes to `OrderService`, which uses transactions and inventory locks. `OrderQuote` calculates totals from catalog prices and checks combined quantities for repeated products.
- **History** — Order items retain product names and prices at purchase. Cancellation restores stock for existing products and soft-deletes the order and its items. Administrators can inspect archived records via `GET /api/orders/all`.
