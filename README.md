# Laravel API — Technical Assessment

A small Laravel 12 / PHP 8.2+ example demonstrating secure, owner-scoped product CRUD, pagination, search, validation, indexing and production troubleshooting. Uses SQLite for a quick local setup; MySQL can be configured separately.

## Setup

Requires PHP 8.2+, Composer 2, PDO SQLite, mbstring and standard Laravel PHP extensions. From the repository root:

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan demo:seed
php artisan demo:token demo@example.test
php artisan serve
```

On Windows, use `Copy-Item .env.example .env` and `New-Item database/database.sqlite -ItemType File` in PowerShell instead of `cp` and `touch`. The local-only demo commands create a user with a random password and issue a personal access token. Do not publish the token, `.env`, or database. Token issuance in a real app should use a dedicated authenticated flow with expiry and revocation.

## API

Send `Accept: application/json` and `Authorization: Bearer <TOKEN>`. Send `Content-Type: application/json` for writes.

| Method | Path | Purpose |
|---|---|---|
| GET | /api/products?search=laptop&page=1&per_page=15 | Search and list owned products |
| POST | /api/products | Create product |
| GET | /api/products/{id} | Read product |
| PUT/PATCH | /api/products/{id} | Update product (PUT requires name and price; PATCH is partial) |
| DELETE | /api/products/{id} | Delete product |

```bash
curl -H 'Accept: application/json' -H 'Authorization: Bearer <TOKEN>' 'http://localhost:8000/api/products?search=laptop&page=1&per_page=10'
curl -X POST -H 'Accept: application/json' -H 'Content-Type: application/json' -H 'Authorization: Bearer <TOKEN>' -d '{"name":"Monitor","price":199.99}' http://localhost:8000/api/products
```

List responses include Laravel pagination metadata and links. Status codes: 200 read/update, 201 create, 204 delete, 401 unauthenticated, 403 forbidden, 404 missing record, 422 invalid input and 429 throttled.

## Assessment walkthrough

1. **API implementation:** `routes/api.php`, `ProductController`, Form Requests, models and policies. Ownership is derived from the authenticated user, never a client-supplied ID. The list query groups OR search predicates to preserve ownership scope. Eloquent binds parameters. Pagination is capped and uses deterministic ordering.
2. **Performance:** see [query analysis](docs/performance.md) for the SQL example, index and verification plan.
3. **Production 500:** see [troubleshooting](docs/production-troubleshooting.md) for the first five checks.
4. **Security review:** see [controller review](docs/security-review.md) for insecure and corrected examples, issue prioritization and explanations.

## Tests

```bash
vendor/bin/phpunit
```

Feature tests cover unauthenticated requests, owner-scoped search and pagination, invalid inputs, cross-owner access, and CRUD. GitHub Actions runs the tests on pushes and pull requests. The test database is in-memory SQLite; add MySQL integration tests before production deployment.

## Scope and verification

This is a standalone demonstration, not a production deployment. The original assessment did not include a sample schema or controller, so the product/order examples are illustrative. PHP source syntax was checked locally; Composer dependencies and feature tests could not be executed in the packaging environment. No measured performance improvement is claimed. Composer resolves dependencies during installation; commit the generated composer.lock after a successful install to make future installs reproducible.
