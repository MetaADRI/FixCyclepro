You are continuing work on FixCycle (Laravel web app, branch feat/provider-web-marketplace). Provider login, onboarding, the booking/bid lifecycle, ratings sync and credibility already exist or are in progress. Build on them. Reuse the existing bookings table, ProviderJobStateService, status mapping, ratings observer and credibility score. Do not duplicate them.

Rules:
- The system is not in production. You may reseed or reset the TEST database freely, but never touch the shared database, and never run a long migration on a timeout-limited tool: if a migration run might take long, give me the exact command to run myself.
- Keep the Blade multi-page architecture, shared theme and assets. No SPA. Small vanilla JS or Alpine is fine.
- Write all files as UTF-8 without BOM. Commit after each part. Run the tests after each part and fix failures. Don't pause for approval between parts. Give a short summary after each (what was built, files changed, how to test).

GOAL
A customer in Lusaka needs a service (electrician, plumber, maid, taxi, etc.). They open a map of providers who are active right now, or swipe through provider cards, pick the best one, tap Engage to get their phone number, get the job done, and rate them. Ratings and reliability build each provider's reputation. Any kind of service provider in Zambia must be able to register freely.

PART A: SERVICE CATALOG AND FREE REGISTRATION
1. Inspect the existing segments/service_types tables. Add a clean, additive service catalog (categories and services, icons, display order, active flag) for non-transport services, linked to the existing offerings tables. Keep transport categories compatible with the existing system.
2. Seed this catalog (idempotent seeder), grouped by category. Include at least:
- Home repair and building: electrician, plumber, carpenter/woodworker, bricklayer/builder, painter, welder/fabricator, tiler, roofer, plasterer, ceiling/gypsum installer, glazier, aluminium and window fitter, locksmith, borehole and pump technician, solar installer, CCTV and alarm installer, electric fence installer, gate automation technician, generator technician, air-conditioning and refrigeration technician, appliance repair, DStv and satellite installer, handyman.
- Home and domestic: maid/housekeeper, house cleaner, laundry and ironing, nanny/childminder, gardener/landscaper, pest control and fumigation, rubbish removal, carpet and upholstery cleaning, tank and water-tank cleaning, office cleaner.
- Transport and delivery: taxi driver, motorbike taxi, private driver/chauffeur, delivery rider, courier, pickup and truck hire, moving and removals, airport transfer, bus/minibus charter, driving instructor.
- Vehicle services: mobile mechanic, auto electrician, panel beater, spray painter, tyre fitter/vulcanizer, car wash, towing, windscreen fitter, car air-conditioning.
- Food and events: chef, caterer, baker/cake maker, event decorator, DJ/MC, photographer, videographer, tent and chair hire, bartender/waiter, event planner.
- Beauty and personal: hairdresser, braider, barber, makeup artist, nail technician, massage therapist, tailor/seamstress, shoemaker/cobbler.
- Tech and office: phone repair, laptop/computer repair, IT support, networking/WiFi installer, web developer, graphic designer, printing, typing and admin support.
- Education and training: home tutor, music teacher, language teacher, fitness trainer.
- Care and health support: caregiver, home nurse, physiotherapist (mark as "credentials recommended").
- Farm and outdoor: farm hand, veterinarian/animal care, tree felling and pruning.
- Security: security guard, security company.
- Other: "Other (specify)".
3. Free registration: a provider can pick MANY services, and can add a custom service name if theirs isn't listed. A custom service goes live immediately under "Other" with the provider's own title, is searchable, and is flagged for admin review, which later promotes or merges it into the catalog. Never block a provider because their service isn't in the list. Provider type: individual or business. Credentials and certificates are optional uploads that earn a "Verified" badge, and are never required to register (except keep vehicle documents required only for transport categories, as already built).
4. Registration and onboarding screens must show the new catalog (search box, category accordions, multi-select chips). Each service has its own rate (from-price, per hour/day/job/km) in ZMW.

PART B: AVAILABILITY AND LOCATION
1. Big, obvious "Active / Available now" toggle on the provider dashboard and top bar (works with the existing availability fields). Toggling on sets is_active_now = true and records last_seen_at.
2. Provider location: by default the registered base location from onboarding (pin drop). Optional "share my live location" setting that updates from the browser's geolocation while the page is open.
3. Heartbeat: while the provider page is open and Active, send a heartbeat every 30-60 seconds. If no heartbeat arrives for N minutes (config, default 10), the provider is automatically treated as offline. Also add a configurable auto-off after M hours.
4. Privacy: the public map and swipe cards show the provider's location blurred by a small random offset (config, default about 150 m, stable per provider so it doesn't jitter). The exact location is only used for distance calculation on the server, and is revealed only to the customer after they engage the provider.
5. Database: add the columns/tables you need additively (is_active_now, last_seen_at, live_lat/live_lng, location_source) with proper indexes.

PART C: SERVICE AREAS
Create a service_areas table/config: name, center lat/lng, boundary (bounding box or polygon), enabled flag, default discovery radius (km). Seed Lusaka as the only enabled area (centre about -15.4167, 28.2833), with default discovery radius 10 km. Only providers whose location is inside an enabled area, and only customers inside an enabled area, take part in discovery. Show a friendly "We're not in your area yet" message otherwise. It must be possible to enable Kafue, Ndola, Kitwe, Livingstone, etc. later without code changes. Also seed a list of Lusaka neighbourhoods (Kabulonga, Woodlands, Chilenje, Matero, Kalingalinga, Kabwata, Garden, Chelston, Roma, Olympia, Northmead, Avondale, Chawama, Emmasdale, Libala, Chainda, Makeni, Chamba Valley, etc.) with approximate centres, so people can pick a neighbourhood when GPS or address search is poor.

PART D: FREE MAP DISCOVERY (CUSTOMER)
1. Use Leaflet with OpenStreetMap data. Put the tile URL and attribution in config/env (MAP_TILE_URL, MAP_TILE_ATTRIBUTION) so we can swap to another free-tier provider or self-hosted tiles without code changes. Default to OSM tiles for development. Include proper attribution.
2. Address search and reverse geocoding: Nominatim (restrict to countrycodes=zm, bias to Lusaka), debounced, cached, with a proper User-Agent and the 1 request per second rule respected. Pin drop is the primary way to set a location, plus "use my location" and the neighbourhood picker. Handle missing or poor Zambian addresses gracefully.
3. Customer discovery page: choose a service (category then service), set or confirm location, and see a map of providers who are Active right now, within the radius (default 10 km, adjustable 2/5/10/20 km up to the area maximum) and inside the service area. Server-side geo query only (PostGIS if available on the DB, otherwise Haversine with a bounding-box prefilter and indexes). Show distance on every result.
4. Markers by category icon, clustering when crowded, a "you are here" marker, a radius circle, and tapping a marker shows a mini card (photo, name, rating, price, distance, Engage / View profile). Poll for changes every 15 seconds (behind an abstraction so it can become websockets later). Optional toggle "also show offline providers" (greyed out).
5. Three views on the same page: Map, Swipe and List, remembering the filters. Filters: service, max price, minimum rating, sort by distance, rating or price.

PART E: SWIPE DISCOVERY (CUSTOMER)
1. A Tinder-style card stack of the same Active providers within the radius. Card: photo, name, headline service, rating and review count, price ("K50-K70/hr"), distance, badge (New/Trusted/Top Rated), reliability, jobs completed.
2. Swipe right = interested (opens the quick profile with an Engage button and adds to a "shortlist"), swipe left = skip. Smooth drag animation with rotation and fade, snap-back if the swipe is too short, touch and mouse support, plus visible buttons and keyboard arrows as alternatives. Undo the last swipe. Tap a card to open the full profile. "No more providers nearby" end state suggesting a larger radius or the map.
3. Use pointer events and CSS transforms. No heavy libraries unless they're tiny and loaded locally.

PART F: PUBLIC PROVIDER PROFILE
Show: photo, name, services with prices, bio, neighbourhood and distance, languages, "Verified" and credibility badges, overall rating out of 5, the star distribution (5-star to 1-star bars), TOTAL number of clients served (a count only), completed jobs, reliability percentage (on-time, no-show rate), response time, member since, and reviews. Reviews are anonymized ("Verified customer" plus the reason text). NEVER show the names of a provider's past clients to customers. Privacy: those names are visible only to the provider.

PART G: ENGAGE AND CONTACT REVEAL
1. Engage creates a real engagement: a booking with dispatch_mode = 'direct_engage', customer, provider, service, short job description, job location pin (default the customer's location), preferred time ("now" or a time), and optional photos. Then, and only then, reveal the provider's phone number with a Call button (tel:) and a WhatsApp button, and the exact job coordinates are shared with the provider.
2. Anti-abuse: engage requires a logged-in customer with a verified phone; limit engagements per customer per day (config, default 10); log every contact reveal; one open engagement per customer-provider pair at a time.
3. The provider gets an in-app notification and confirms or declines, with an ETA. A decline notifies the customer and suggests the next providers on their shortlist.
4. Lifecycle for direct engagements reuses the existing state machine: Engaged, Accepted, On The Way, Arrived (arrival check-in), In Progress, Completed, Customer Confirmed (or auto-confirm after 48 hours), Rated. Arrival check-in: the provider taps "I've arrived" and the server records the distance between their GPS position and the job location. A check-in within about 300 m counts as verified arrival evidence.

PART H: RATINGS, PENALTIES AND RELIABILITY
1. After a job is confirmed complete, the customer rates 1-5 stars. A written reason is REQUIRED for ratings of 3 stars or lower and optional otherwise, with quick-pick reason tags (on time, professional, good price, poor work, rude, overcharged, etc.). The provider may reply publicly. One rating per engagement, and only for engagements the customer actually made.
2. Automatic reliability rules (all thresholds configurable in one config file):
- On time or within a grace period of 15 minutes: the customer's rating stands.
- Late beyond grace but arrived: the customer's star rating is capped at 3 (they may rate lower), and the lateness is recorded.
- No-show with an excused cancellation made by the provider in advance (config, default at least 2 hours before): no star penalty, but it is counted in their cancellation rate.
- No-show where the provider gives a reason after the fact: a 2-star rating entry is recorded automatically.
- No-show with no reason, or no response within 24 hours: a 1-star rating entry is recorded automatically.
3. Anti-abuse for no-show claims: the customer reports "didn't show up", the provider is notified and has 24 hours to respond with a reason or dispute it, and the penalty is applied after that window or on the provider's reason. If the provider's arrival check-in shows they reached the location, or they dispute the claim, the case goes to Disputed (admin review queue) and no penalty is applied until it is resolved. Limit how many no-show reports one customer can file per week, flag customers with a high rate of reports that get reversed, and let admins reverse any penalty.
4. Repeat offenders: after configurable thresholds (for example 3 no-shows in 30 days), show a warning, then lower their visibility in the swipe stack and map sorting, then a temporary suspension from Active status. Always notify the provider with the reason and let them appeal.
5. Credibility score: keep the existing weighted score, include lateness, no-shows, cancellations and response time, and show a reliability percentage on the profile.
6. Make sure the rating penalty entries work with the existing provider_reviews table and its 1-5 check constraint and sync with booking_ratings as already designed.

PART I: PROVIDER DASHBOARD UPDATES
Active toggle at the top, new engagement requests and unread notifications, today's jobs, the latest rating with the reason, overall rating and star breakdown, reliability percentage, total clients served, a PRIVATE client history (names, dates, services, ratings received), earnings summary (read-only), and any pending no-show reports with a Respond button.

PART J: DEMO DATA, TESTS AND QA
1. Seed about 40 Lusaka providers across many categories and neighbourhoods (use neighbourhood centres with small jitter, plus a few just outside the 10 km radius and a few outside Lusaka to prove exclusion). Some Active, some offline, some with a stale heartbeat. Vary ratings, prices, review counts, photos (placeholder avatars), badges. Include customers and engagements in every status, with several reviews and a couple of no-show cases. Keep the demo logins in the README.
2. Tests: geo radius and service-area filtering; Active/heartbeat expiry; swipe-list endpoint; engage creates the booking and reveals the phone only after engagement; engagement rate limit; lifecycle; every rating and penalty rule above; dispute path; privacy (client names never exposed in public profile responses); policies; catalog seeding idempotency; plus one end-to-end test of: customer picks location, finds an Active electrician within 10 km, engages, provider confirms, arrives, completes, customer confirms and rates, and the score updates.
3. Manual QA checklist covering mobile browser behaviour (swipe on touch screens, map performance with 40 markers, slow connection) and a list of known gaps. Finish with recommendations (verification of identity, in-app chat, payments, admin moderation tools, push notifications).

Work in this order: A, B, C, D, E, F, G, H, I, J. Start now.