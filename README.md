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

Demo accounts (after seeding `.env.testing` / `fixcycle_test`):

- Provider web: `provider.demo@fixcycle.test` / `Password123!` (`/provider/login`)
- Customer web: `customer.demo@fixcycle.test` / `Password123!` (`/login`, then `/app`)

`ProviderWebDemoSeeder` is idempotent and seeds Lusaka service areas, the service catalog, about 40 providers across categories and neighbourhoods, extra customers, engagements in every status, several reviews, and two no-show cases. Provider `demo.02` to `demo.40` and customer `demo.02` to `demo.09` use the same password `Password123!` with their matching email prefix.

The seeded dataset includes providers close to the centre, three just outside the 10 km radius, and four outside Lusaka to prove exclusion. It also includes a mixture of Active, offline, and stale-heartbeat providers, varied ratings, prices, badges, and placeholder avatars that fall back to the standard no-image asset.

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
- Check the map with 40 markers: clusters/pins load quickly, stale and offline providers are not shown as Active, and blurred markers match the list.
- Throttle the browser to slow 3G and reload discovery; verify skeletons/placeholders, no layout jumps, no duplicate requests, and graceful empty/error states.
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


 

