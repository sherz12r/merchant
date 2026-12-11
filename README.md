# Merchant Catalogue Hub

A small Symfony API with a hub-owned product catalogue and master stock. Merchants authenticate with `X-Merchant-Key` (only a SHA-256 digest is stored); their assortment and decimal price live in the `merchant_product` association. Every catalogue read and stock write is scoped through that association.

## Run

```bash
docker compose up --build
```

The API is then available at `http://localhost:8080`. Migrations run automatically. The database starts empty; create merchants, products, stocks, and assortment rows through a fixture, migration, or SQL appropriate to your environment.

## API

```http
GET /api/products
X-Merchant-Key: <merchant api key>
```

Returns only products in that merchant's assortment, including that merchant's price and hub master stock.

```http
PATCH /api/products/{sku}/stock
X-Merchant-Key: <merchant api key>
Content-Type: application/json

{"quantity": 42}
```

`quantity` is an absolute, non-negative integer. A SKU outside the caller's assortment returns `404`, deliberately hiding whether it exists in another assortment. Stock is master hub data, so when the same product is deliberately assigned to multiple merchants, they see the same total.

## PostgreSQL integration test

```bash
docker compose --profile test run --rm test
```

The test migrates a real PostgreSQL test database, creates two merchants with disjoint assortments, and proves one cannot list or modify the other's product. It also verifies the other merchant's stock remains unchanged.

If the named Docker volume predates the test-database init script, reset it once with `docker compose down -v` before running the test.
