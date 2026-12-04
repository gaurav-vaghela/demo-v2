# API regression: under 1 second to 8 seconds

First reproduce the request and compare application timing, query count, slow-query logs, database CPU/I/O, lock waits and external calls. Inspect changes in data volume, deployments, query plans and N+1 queries. Use sampled instrumentation without logging sensitive bindings.

Assumed MySQL example schema: orders(id BIGINT primary key, user_id BIGINT, status VARCHAR, total DECIMAL, created_at DATETIME). The assessment did not provide actual SQL or schema.

```sql
SELECT * FROM orders WHERE user_id = 101 AND status = 'completed'
ORDER BY created_at DESC LIMIT 20;

EXPLAIN SELECT id, total, created_at FROM orders
WHERE user_id = 101 AND status = 'completed'
ORDER BY created_at DESC, id DESC LIMIT 20;

CREATE INDEX idx_orders_owner_status_date
ON orders (user_id, status, created_at, id);

SELECT id, total, created_at FROM orders
WHERE user_id = 101 AND status = 'completed'
ORDER BY created_at DESC, id DESC LIMIT 20;
```

The equality filters lead the index; the trailing columns support stable ordering and may avoid a separate sort. Selecting only required columns reduces transfer. Check EXPLAIN before and after for index choice, estimated rows and filesort; use EXPLAIN ANALYZE on a representative safe environment. Compare repeated p50/p95 timings, query counts and correctness at realistic volume. Indexes cost disk space and write overhead; avoid redundant indexes.

The actual product API migration indexes (user_id, created_at, id). Leading-wildcard LIKE search cannot generally use an ordinary B-tree for text lookup; consider engine-specific full-text search if semantics are acceptable. Offset pagination and count queries become expensive at scale; consider cursor pagination with the same stable ordering if numbered pages are not required. Use eager loading for relationships only when needed. Cache only after profiling, with tenant-aware keys and invalidation.
