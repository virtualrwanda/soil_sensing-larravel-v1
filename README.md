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

Weather is fetched server-side from Open-Meteo using each farm's registered coordinates and saved in `weather_readings`. These are model estimates, separate from soil sensor measurements. Current values, UTC observation/retrieval times, coordinate snapshots and the provider payload (including the forecast) are retained. Repeated farm/location/observation timestamps update the same record. Farmers can download their own history from Weather. District, sector and cell are optional farm registration/edit fields.

Run `php artisan migrate` to add the location fields and weather history table. Run `php artisan soil:collect-weather` for collection now. For continuous hourly collection, configure the host scheduler to run `php artisan schedule:run` every minute from `laravel/`. On serverless hosting, use an external scheduled worker with the same database; page visits alone cannot ensure continuous collection. Requests are cached for 15 minutes; failures do not create synthetic weather rows. Existing history is retained when coordinates change. Units: air temperature ?C, humidity %, precipitation mm per provider interval, wind km/h. https://open-meteo.com/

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

## Hardware device setup

Open **Device setup** at `/dashboard/devices`. Register a serial under a farm and copy its one-time key. Configure firmware with your server's reachable LAN IP / HTTPS URL, serial and key. `127.0.0.1` on an ESP32 or other device refers to that device, not the computer running Laravel. For LAN development run `php artisan serve --host=0.0.0.0 --port=8000` and configure the host firewall as needed.

Authenticated endpoints (all require `Authorization: Bearer DEVICE_KEY` and `Accept: application/json`):

- `GET /api/device/config?serial=YOUR-SERIAL`: farm coordinates, crop, units, reporting interval and endpoint URLs.
- `POST /api/device/heartbeat`: JSON `{"serial":"YOUR-SERIAL"}`; updates last contact only.
- `POST /api/readings`: JSON with serial, optional ISO timestamp and actual sensor measurements as in the example above; updates last contact and saves calculated values.

Send `Content-Type: application/json` for POST requests. Default reporting interval is 300 seconds; allowed range 30–86400. Firmware must fetch configuration and implement this interval. Keys can be replaced and devices disabled on the setup screen. Replacing a key immediately invalidates the old key. No firmware has been flashed by this setup; these are server-side configuration and integration endpoints. HTTP status: 201 saved reading, 200 config/heartbeat, 401 invalid/disabled key, 422 validation, 429 rate limit. Retries currently produce separate reading records; do not blindly retry successful requests.

## Vercel deployment

Vercel project: `soil-sensing-laravel`, root directory `laravel`. Uses the community PHP 8.4 runtime, pinned as `vercel-php@0.8.0`. Runtime storage and compiled views use `/tmp`; no application data is stored there. Sessions use encrypted cookies. Database-backed cache is required for consistent rate limits across function instances.

Set these in the Vercel dashboard for the deployment environment: APP_KEY (a new production-only Laravel key), APP_URL, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD and provider-required TLS options. Never reuse the local .env file in Git. Use externally hosted MySQL reachable from Vercel. Run `php artisan migrate --force` from a trusted workstation/CI against that cloud database; migrations are not run during requests or every Vercel build. Do not configure a local XAMPP host or ephemeral SQLite database. Public pages can render before the database is connected, but login, registration, dashboards and device endpoints need it.

### Completing the production database connection

In Vercel → soil-sensing-laravel → Settings → Environment Variables, set DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME and DB_PASSWORD for Production. DB_CONNECTION is currently mysql. The database must be hosted remotely and reachable from Vercel. Set MYSQL_ATTR_SSL_CA to a deployed CA file path when required by the MySQL provider. APP_KEY is already configured; do not replace it after users start signing in.

Using a trusted local deployment environment configured with that same cloud database, run:

```sh
php artisan soil:check-config
php artisan migrate --force
php artisan soil:check-config
```

Do not run migrations against local XAMPP expecting Vercel to receive the data. Redeploy Vercel after setting production environment variables. Never add a public web endpoint that executes migrations. Configure the ESP32 server URL as https://soil-sensing-laravel.vercel.app; its API key is the registered device key, not the database password.

## PostgreSQL conversion (current deployment target)

The app now defaults to PostgreSQL, and Vercel uses `DB_CONNECTION=pgsql` with `DB_SSLMODE=require`. The existing local `.env` remains on MySQL so the source data is preserved. GitHub Actions tests migrations and workflows on PostgreSQL 16. The Laravel migrations create the PostgreSQL schema; do not import the legacy MySQL schema.sql.

1. Create a dedicated empty PostgreSQL database (for example Neon).
2. Set `DB_URL` to the provider's PostgreSQL connection URL directly in Vercel's environment settings. It should include required TLS settings. Alternatively set DB_HOST, DB_PORT=5432, DB_DATABASE, DB_USERNAME and DB_PASSWORD. Do not commit credentials.
3. From a trusted machine with PHP's pdo_pgsql extension enabled, configure a temporary deployment environment for that target and run `php artisan migrate --force`. Never overwrite the local MySQL settings until the data is transferred and verified.
4. Run `php artisan soil:export-postgres --source=mysql` while the source MySQL credentials are configured. The command writes a private SQL transfer under `storage/app/private/`, excluded from Git. It includes users, farms, devices, readings and farm logs with existing IDs and resets PostgreSQL sequences. It excludes sessions, cache, job queues and migration metadata.
5. Import the generated SQL into the EMPTY migrated PostgreSQL database using `psql --set ON_ERROR_STOP=on --file=PATH`, with the connection supplied securely through your PostgreSQL client/environment. An import error rolls back inserts; do not rerun against a populated target.
6. Run `php artisan soil:check-config` against the cloud database, redeploy Vercel, and test account login, datasets, charts and device submissions.

Passwords are preserved as hashes, so existing logins continue working after import. No APP_KEY is exported; preserve the production key already configured. Transfer files contain personal information and credential hashes; protect and remove them after verification. Older MySQL deployment notes above are superseded by this PostgreSQL section.

## Accounts and farm ownership

My account (`/dashboard/account`) lets signed-in users edit their name, email and password after confirming their current password. User accounts (`/dashboard/users`) is administrator-only and allows creating regular accounts and editing account details. Administrator assignment is an explicit operator action via `php artisan soil:make-admin USER_ID`; public signup and posted form fields cannot grant administrator privileges. No account is promoted automatically by migrations. Identify and confirm the intended account before using that command.

Farms, devices, sensor history, reports and datasets remain scoped to each owning user. Users can edit their own farm details in Farms & records. Profile changes retain the same account ID, preserving farm ownership. Admin account editing does not transfer farms or provide a bypass around the existing owner-only farm routes.

## Farm selection and live overview

The overview lists the signed-in user's farms as selectable cards and a selector. `?farm_id=ID` scopes statistics, sensor history, weather and field activity to that farm; unowned IDs return 404. `GET /overview/live?farm_id=ID` is authenticated, non-cacheable HTML for the dashboard's five-second polling. It performs no sensor writes. Refresh stops in hidden browser tabs, can be paused independently of device uploads, and backs off on failures. Latest reading timestamps and a five-minute freshness label distinguish older data. Chart summaries remain daily averages, while the latest sensor table shows the newest individual reading per device. New readings appear on the next successful poll after the device sends them; this does not increase the device reporting frequency.

### Live refresh performance update

The browser now requests only the latest-reading table every 15 seconds. The live endpoint uses two batched data queries (farm ownership and devices/latest readings), excluding session and throttle middleware queries. It does not recalculate analytics, redraw charts, re-fetch weather, or rebuild the entire overview. Historical charts/statistics update on page reload. Hidden tabs and paused refresh send no scheduled requests; failures back off to two minutes. This supersedes the previous five-second full-overview refresh behavior.

## Reassigning an existing sensor

Device setup now offers **Assign this device to another farm**. Use it instead of registering a duplicate serial. It retains the same physical device ID, serial number, API-key hash, reporting interval and upload settings. Reassignment is restricted to the current owner's farms. Pause transfer before physically moving the probe; resume after positioning it in the new farm. The firmware does not need a replacement key.

Readings now store their own farm_id. The migration fills this field for existing rows from the device's assignment at migration time; it cannot reconstruct undocumented moves made before this feature. Subsequent assignment changes do not modify existing reading farm references. Dataset tables/exports and historical charts use each reading's original farm. Assignment records retain previous farm, start/end time and the reading boundary; a new assignment starts without showing readings from previous assignments, including a move back to a former farm. New uploads are associated with the current assignment at server receipt time, not inferred from a device-supplied timestamp. Harvest/fertilizer notebooks are unaffected.

## Repair historical weather gaps

Run `php artisan soil:backfill-weather --dry-run` to audit missing/incomplete matches without external calls. After permitting GPS transfer to Open-Meteo, run `php artisan soil:backfill-weather --limit=100` against the intended database. Optional `--farm=ID` restricts the run. Repeat to cover remaining groups. Each request uses the saved reading GPS pair and UTC day, never today's farm address for an old reading. Missing farm IDs or GPS coordinates are skipped and reported. Rows without a historical farm assignment need operator review before repair.

Archive data is reanalysis; recent dates use the provider's recent model data. These are hourly model estimates, not exact on-site observations. Matches must fall in the same UTC hour; no previous-hour substitution. Source, retrieval time, requested GPS and provider grid coordinates are retained. Existing values are preserved and only null fields are filled; unavailable or invalid provider values stay missing. For precipitation, hourly archive/model values refer to the preceding hour, whereas current-condition intervals follow the provider payload. Do not interpret the two as identical sampling durations. Cloud repair requires the weather migration and a trusted runner connected to the production database.

To cover readings without device GPS, an operator may run `php artisan soil:weather-use-farm-locations` (optional `--farm=ID`) before historical backfill. This stores separate weather-only coordinate snapshots from each reading's original farm and labels them `registered-farm-unverified-history`. Raw sensor coordinates remain unchanged, and later edits to the farm location do not move an existing snapshot. New device uploads without a complete GPS pair snapshot the receiving farm with source `registered-farm-at-receipt`. Weather coordinates and their location source appear in sensor tables and dataset exports. This is a registered farm location estimate, not confirmation of the device's historical physical position.

Dataset table and full CSV export use current registered farm latitude, longitude and altitude for the main geography columns. They use each reading's associated farm even after a device moves. Missing registered altitude stays blank. Raw reading coordinates and saved weather-location snapshots are retained; weather matching continues to use its recorded location and UTC hour. Geography sorting uses the registered farm values shown in the table.

## Farm map tools

The farm map supports street/satellite layers, local search by registered farm name/crop/UPI/address, and direct `latitude, longitude` navigation. Search does not send farm names or addresses to an external geocoding provider. Satellite imagery is not live. Imagery and map tiles require internet access and retain provider attribution.

Use **Draw / edit boundary** on a farm card. Draw up to 100 corners, adjust vertices, preview the estimated area, then explicitly save. Drawing does not require a UPI. Registered area changes only when the separate checkbox is selected. The pin and historical reading/weather coordinates are preserved. Imported multipart or holed geometries remain visible; drawing a replacement creates a single polygon. Server validation rejects crossed, invalid or oversized polygons; ownership checks and a boundary version prevent cross-account saves and accidental overwriting of concurrent farm edits. Drawn boundaries are estimates and are not registry verified.

Selecting a farm opens a live details modal with registered geography, current and previous device assignments, latest soil measurements/calculations, matched weather, latest saved farm weather, the last 12 readings, last 10 field records and record totals. Authenticated `GET /farms/{farm}/map-data` reads only the owner's data. The modal polls every 10 seconds, pauses when hidden/closed, supports manual pause/refresh and backs off on errors. This updates the display after the device uploads; it does not change device reporting intervals or fetch new provider weather every 10 seconds. Sensor timestamps use Kigali time and weather timestamps use UTC. Boundaries save through authenticated `POST /farms/{farm}/boundary` with CSRF protection and no schema migration.

Leaflet.draw 1.0.4 is bundled in `public/map-libs/leaflet-draw-1.0.4/` with its MIT license. The app uses custom drawing buttons, not the plugin's optional icon toolbar.

## Harvest and fertilizer datasets

Datasets now include a searchable harvest/fertilizer ledger with farm, event type and date filters, matching totals, a CSV download and an entry form. Existing farm records appear immediately, including farms with no devices or sensor readings. The ledger exports each event once with its date, item, quantity in kg, farm/crop/address and registered geography. Owner checks apply to all filters and exports; CSV values are protected against spreadsheet formula injection.

Sensor dataset rows and their full CSV additionally include `farm_harvest_kg_on_reading_date` and `farm_fertilizer_kg_on_reading_date`, joined to each reading's original farm and recorded calendar date (Kigali time). These are daily farm totals, not measurements at the sensor timestamp. They repeat across sensor readings on the same farm/day; do not sum them across sensor rows. Use the field-records ledger for event totals. A missing event stays blank rather than being fabricated as zero. Date-only field records cannot establish whether fertilizer was applied before or after an individual reading on the same day. No database migration is needed.

Both sensor and harvest/fertilizer datasets include a `season` column in the table and CSV. The label is derived from the reading/event date using the existing Rwanda A/B/C calendar, not from today. Season A uses the ending year (September 2026 through February 2027 is A 2027); September defaults to A. Dataset search accepts full labels such as `A 2027`; field-record CSV exports retain that search filter. Season column sorting follows record dates. Existing stored records gain labels without a migration.
