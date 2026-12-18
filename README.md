# SoilScan — Laravel + MySQL

The active application is in `laravel/`. The original PHP prototype remains in the root for reference.

## Run locally

1. Start MySQL in XAMPP and create an empty database named `soil_scanner_laravel` (separate from the prototype database).
2. In `laravel/.env`, configure DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD.
3. Run from `laravel/`:

```powershell
composer install
php artisan key:generate
php artisan migrate
php artisan serve
```

Open http://127.0.0.1:8000. No Node build is needed. For Apache, configure a virtual host whose DocumentRoot is `C:/xampp/htdocs/soil_scaner/laravel/public`; only the public directory should be web accessible.

Register an account, create a farm and register a device. Copy its one-time API key. Send POST `/api/readings` with Content-Type: application/json, Accept: application/json and Authorization: Bearer YOUR_KEY:

```json
{"serial":"RW-001","n":45,"p":22,"k":160,"ph":6.3,"moisture":38,"temperature":24,"ec":450,"farm_size_ha":1.5,"latitude":-1.94,"longitude":30.06,"altitude":1500,"time":"2026-12-18T10:00:00+02:00"}
```

N/P/K are mg/kg, moisture %, temperature Celsius, EC µS/cm, altitude metres and farm size hectares. Missing measurements remain null. Repeated P and K from the original request are represented once; pH is supported separately. Reading locations and size are snapshots and do not overwrite farm registration.

Calendar: A September–February (ending-year label), B March–June, C July–September. September defaults to A; C overlaps for marshland agriculture. This is calendar context, not rainfall prediction. Source: https://www.statistics.gov.rw/sites/default/files/documents/2025-02/SAS%202024B.pdf

Weather is fetched on demand from Open-Meteo in the browser and is not stored with historical readings. https://open-meteo.com/

Tests: `php artisan test` (isolated SQLite in-memory database). Use HTTPS, APP_DEBUG=false, dedicated DB credentials and backups for public deployment. The original database is not automatically migrated into Laravel.

## Dashboard interface

The public homepage is a custom landing page; authenticated users see their farm workspace at `/` or `/dashboard`. Tailwind CSS v4 currently loads through the browser CDN and requires internet access. Charts are rendered as accessible SVG and CSS bars using actual owner-scoped data, with no chart library dependency. For a production asset pipeline, replace the browser CDN include with compiled Tailwind assets using the existing Vite configuration.

Statistics cover all registered farms and all-time logs; charts explicitly show 30-day sensor history and six calendar months of recorded activity. Sensor summaries use the latest reading per device, including stale readings; the connectivity panel highlights missing recent readings. Insights summarize records and coverage rather than prescribing fertilizer doses. Crop allocation uses the full registered area of each farm. Missing measurements are excluded from averages.

Workspace pages: `/dashboard` (overview), `/dashboard/sensors`, `/dashboard/crops`, `/dashboard/fertilizer`, `/dashboard/insights`, and `/dashboard/farms` (farm/device registration and field records). Navigation uses normal page requests and a responsive mobile drawer. The active theme is blue and slate.

## GitHub and hosting

The runnable Laravel application lives in `laravel/`; the old root PHP prototype is excluded from Git. GitHub Actions runs the PHP test suite and compiles Blade views on pushes and pull requests.

Deploy on PHP 8.2+ hosting with MySQL, with the document root set to `laravel/public`. GitHub Pages cannot execute Laravel or provide MySQL. On the host:

```sh
cd laravel
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
cp .env.example .env
# Set APP_URL, APP_ENV=production, APP_DEBUG=false, and MySQL credentials.
php artisan key:generate
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Preserve the existing APP_KEY on subsequent deployments. Give the PHP process write access to storage and bootstrap/cache. Configure HTTPS and backups. Never publish .env, the database, logs, uploaded datasets or credentials. The current UI uses public CDN assets (Tailwind browser runtime, Chart.js, Leaflet and DataTables); there is no required npm build for the active views. The existing Vite scaffold is not currently used by those views.
