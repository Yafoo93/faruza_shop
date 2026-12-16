# Production deployment

The production stack uses PostgreSQL 16, Laravel/Apache, and React/Nginx.

1. Install Docker Engine and Docker Compose on the host.
2. Copy `.env.hosting.example` to `.env` and replace every placeholder.
3. Generate the Laravel key locally with `php artisan key:generate --show` from `backend`.
4. Start the stack with `docker compose up -d --build`.
5. Create the first users with `docker compose exec backend php artisan db:seed --force` if the production seeders are appropriate.
6. Put the web service behind the host's HTTPS reverse proxy and set `APP_URL` to the public HTTPS URL.

Database data is stored in the `postgres_data` Docker volume. Back it up regularly with `pg_dump`; do not rely on the container filesystem as a backup.

## Moving existing SQLite data

Do not run the seeders over real production data. Create the PostgreSQL schema with migrations, then migrate the SQLite rows with a database migration tool such as `pgloader`, preserving primary keys and foreign-key order. Verify row counts and financial totals before switching the application. Keep the SQLite file as a read-only rollback copy until the PostgreSQL deployment is accepted.

## Barcode scanners

Configure the scanner to append Enter after each scan. In the POS page, keep focus in “Scan barcode or enter SKU”. The scanned value is matched exactly against the product SKU and the product is added to the cart.
