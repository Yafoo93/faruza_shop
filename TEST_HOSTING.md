# Free test deployment

This test-only setup uses Supabase for PostgreSQL, Koyeb for Laravel, and Vercel for React. Free services may sleep or pause and do not replace production backups.

## 1. Supabase database

1. Create a free Supabase project and save its database password.
2. Open **Connect** and copy the **Session pooler** connection string on port `5432`.
3. Append `?sslmode=require` if the copied string has no query string, or `&sslmode=require` if it already has one.
4. Keep this connection string private. It becomes Koyeb's `DATABASE_URL` value.

## 2. Koyeb Laravel API

Create a Web Service from `Yafoo93/faruza_shop` with:

- Builder: Dockerfile
- Work directory: `backend`
- Dockerfile: `Dockerfile`
- Exposed port: `80`
- Instance: Free

Set these environment variables:

```text
APP_NAME=Faruza Shop
APP_ENV=production
APP_DEBUG=false
APP_KEY=<output of php artisan key:generate --show>
APP_URL=https://<koyeb-service-domain>
LOG_CHANNEL=stderr
DB_CONNECTION=pgsql
DATABASE_URL=<Supabase Session pooler connection string>
DB_SSLMODE=require
CACHE_DRIVER=file
SESSION_DRIVER=file
QUEUE_CONNECTION=sync
```

The container runs `php artisan migrate --force` during startup. After the first successful deployment, create the initial accounts only if the test database is empty:

```text
php artisan db:seed --force
```

## 3. Vercel React frontend

Import `Yafoo93/faruza_shop` and configure:

- Root directory: `frontend`
- Framework preset: Create React App
- Build command: `npm run build`
- Output directory: `build`
- Environment variable: `REACT_APP_API_URL=https://<koyeb-service-domain>/api`

Deploy, then test login, product creation, barcode lookup, checkout, credit payment, refund, and logout. Use test data only.
