# 20230420, 
# Merged subscription plan for all segment branch into ms-v2 base code

# Multi-Service Branch 2021-11-08

This branch is creating to write the code for all-in-one (multi-segments).

#Project's Technical summary

1) Laravel version : 9 (see composer.json — older notes claiming 5.6 were stale)
2) PHP version : >=8.1
3) Database : MySQL (legacy) → PostgreSQL (Neon.tech) for deployment


# Project configuration has divided into 2 parts
  A) Vehicle Based/Taxi  (service completes by vehicle)
  B) Helper Based/ Handyman (service completes by person)
  
  
  
# Modules has covered as listed below
1) Taxi Company
2) Driver agency
3) Corporate
4) Discount
5) Referral system
6) Role & permission with area wise
7)  

# Provider Web Demo (test DB)

Demo accounts (after seeding `.env.testing` / `fixcycle_test`; all use password `Password123!`):

Provider web (`/provider/login`) — 10 approved, 100%-complete Lusaka profiles with CV details:

| Email | Name | Craft | Neighbourhood |
| --- | --- | --- | --- |
| `provider.demo@fixcycle.test` | Mwamba Musonda | Electrician | Woodlands |
| `provider.demo.02@fixcycle.test` | Chanda Phiri | Plumber | Kabulonga |
| `provider.demo.03@fixcycle.test` | Banda Zulu | Carpenter/Woodworker | Chilenje |
| `provider.demo.04@fixcycle.test` | Tembo Banda | Painter | Matero |
| `provider.demo.05@fixcycle.test` | Ncube Mwale | Air-conditioning and refrigeration technician | Kalingalinga |
| `provider.demo.06@fixcycle.test` | Sakala Chisenga | Appliance repair | Kabwata |
| `provider.demo.07@fixcycle.test` | Mwila Lubasi | Phone repair | Garden |
| `provider.demo.08@fixcycle.test` | Kachingwe Monze | Laptop/Computer repair | Roma |
| `provider.demo.09@fixcycle.test` | Mulenga Mubanga | House cleaner | Olympia |
| `provider.demo.10@fixcycle.test` | Hamaamba Siame | Solar installer | Kamwala |

Phone sign-in depends on which database the app is running against:

- `.env.testing` / `fixcycle_test` after `ProviderWebDemoSeeder`: provider `0955200001` (`+260955200001`), customer `0977100002` (`+260977100002`).
- `.env` Neon demo data: provider `0971000001` (`+260971000001`), email `provider.demo@fixcycle.test`. The `+260955...` numbers only exist after seeding the test DB.

Customer web (`/login`, then `/app`):

- `customer.demo@fixcycle.test` (Demo Customer)
- `customer.demo.02@fixcycle.test` (Chipo Banda)
- `customer.demo.03@fixcycle.test` (Lusaka Mwila)

`ProviderWebDemoSeeder` is idempotent and seeds the Lusaka service area and neighbourhoods, the service catalog, 10 complete Lusaka providers, 3 customers, engagements in every status, reviews, and two no-show cases. All provider coordinates stay inside the Lusaka bbox; exact GPS pinpoints are captured only when a provider activates from the dashboard with device location enabled.

Local Leaflet assets in `public/js/leaflet` are loaded by `resources/views/web/partials/leaflet.blade.php`; no external CDN script is required for the map to initialise.

Seed test DB (PowerShell):

```powershell
$env:APP_ENV='testing'; $env:APP_ENV_FILE='.env.testing'; php artisan tinker --env=testing --execute="require_once database_path('seeds/ProviderWebDemoSeeder.php'); (new ProviderWebDemoSeeder)->run(); echo 'seeded';"
```

Run dev server against test DB (PowerShell):

```powershell
$env:APP_ENV='testing'; $env:APP_ENV_FILE='.env.testing'; php artisan serve --host=127.0.0.1 --port=8000
```

Provider tests (PowerShell):

```powershell
$env:APP_ENV='testing'; $env:APP_ENV_FILE='.env.testing'; php vendor\phpunit\phpunit\phpunit --filter ProviderAuthTest
$env:APP_ENV='testing'; $env:APP_ENV_FILE='.env.testing'; php vendor\phpunit\phpunit\phpunit --filter ProviderOnboardingTest
$env:APP_ENV='testing'; $env:APP_ENV_FILE='.env.testing'; php vendor\phpunit\phpunit\phpunit --filter ProviderDiscoveryWebTest
$env:APP_ENV='testing'; $env:APP_ENV_FILE='.env.testing'; php vendor\phpunit\phpunit\phpunit --filter ProviderMarketplaceFlowTest
$env:APP_ENV='testing'; $env:APP_ENV_FILE='.env.testing'; php vendor\phpunit\phpunit\phpunit --filter WebEngagementTest
$env:APP_ENV='testing'; $env:APP_ENV_FILE='.env.testing'; php vendor\phpunit\phpunit\phpunit --filter ServiceCatalogSeederTest
```

Manual QA checklist:

- On a touch device, swipe the provider card stack left and right; confirm cards do not scroll the page and that taps still open the profile.
- Check the discovery map with 10 Lusaka markers: pins load from local Leaflet assets, bounded to Lusaka, and blurred markers match the list.
- Throttle the browser to slow 3G and reload discovery; verify skeletons/placeholders, no layout jumps, no duplicate requests, and graceful empty/error states.
- On provider onboarding and dashboard, enable device location and confirm the map zooms to the GPS pinpoint; deny permission and confirm manual placement or saved base location still works.
- Pick a point inside Lusaka and outside Lusaka; confirm the radius filter, service-area message, and max-radius clamp behave correctly.
- Confirm the customer cannot see a provider phone number or customer names before engagement or in the public profile.
- Run a full booking as customer and provider using the demo logins: engage, accept with ETA, arrive, complete, customer confirm, rate, and verify the score and reliability percentage update.
- Check a no-show report, dispute it as provider, and confirm penalties appear only when resolved against the provider.

Known gaps:

- Payments and escrow are not implemented; engagements are service requests only.
- There is no in-app chat; contact is by revealed phone/WhatsApp link after engagement.
- Identity verification is demo-only and relies on a seeded verified flag.
- Push notifications are not wired; notifications are stored for in-app rendering only.
- Admin moderation is limited to existing back-office screens rather than a dedicated web moderation console.
- Geocoding and map tiles depend on Nominatim/OpenStreetMap availability and cached responses.
- No offline caching or service worker beyond the existing offline page.

Recommendations:

- Add identity verification with document checks and liveness review before enabling high-value categories.
- Add in-app chat with message moderation and attachment scanning.
- Add staged payments, refunds, and dispute resolution with a payment provider.
- Add admin moderation tools for provider claims, reports, penalties, and manual verification.
- Add push notifications for new engagements, ETAs, arrival, completion, and no-show deadlines.

# Maintenance

The old `/clear-cache`, `/queue-start`, and `/queue-restart` web routes were removed.
Run these from the shell instead:

```bash
php artisan cache:clear      # clear application cache
php artisan route:clear      # clear compiled routes
php artisan view:clear       # clear compiled blades
php artisan config:clear     # clear cached config
php artisan queue:restart    # restart queue workers
php artisan queue:work       # run queue worker locally (production: Render worker service)
```

Health check for uptime monitoring: `GET /health` (returns 200).


 

