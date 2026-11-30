# instinct-work: current summary

Branch only; develop is untouched. 88 tests pass on MariaDB 10.11.9 (1337 assertions). On SQLite without PHP intl the 4 admin tests fail and the rest pass.

**Built:** Google login (Facebook behind a setting), onboarding, categories and products with WebP images, bulk price editor (search, sort), QR studio with live preview, print studio (label sheet, store card, shelf talker, table stand, poster, mPDF), public product/store/category pages, subscriptions and mock payment gateway (HMAC, idempotent, grace, auto-hide), invoice PDF, queued confirmation email, Filament admin at /admin (merchants, reports, payments, subscriptions, ad slots, plans, settings, activity log, impersonation, funnel widgets), marketing site and /styleguide, SEO files and security headers, README with screenshots. Fixed during video-shot capture: bulk price save no longer 500s (lazy-load), price validation errors are in Arabic, onboarding inputs use the design tokens, admins can edit merchants, settings table renders bool/int values, activity_log morph ids accept string keys. Missing Google credentials now show a clear notice on /login instead of a Google error, failed callbacks log only a safe allowlist (incident id, provider, exception class, HTTP status, OAuth error code); full detail lives 7 days in cache keyed by the incident id, and /login shows the same safe fields plus the id in local, and dev-only local sign-in routes (/dev/login/merchant, /dev/login/admin) exist only in local/testing envs.

**Unverified or not built:** real Paymob/Fawry, phone scan of a printed QR, real Google login, real MySQL 8 (MariaDB used), 3G/Lighthouse/LCP/size checks, SortableJS CDN in a browser, Livewire editor, full icon set, 320px audit of every page, legal texts, real photos.

The round history below is the detailed log. Some early "Not done" lines in it are outdated; this summary wins.

---
# instinct-work: status of the build against SRS.md

Built on this branch only. 71 automated tests pass (SQLite in memory): `php artisan test`.

## Done
- P1 (partial): Arabic RTL error pages, lang/ar messages.
- P2: Google login, Facebook behind the `facebook_login_enabled` setting, onboarding, middleware, policies.
- P3: products, categories, quick bulk price editor, soft delete, image upload (WebP, variants), product limit.
- P4: ProductResolver (all six cases), QrService (PNG/SVG, cached), QR image route, scan counting.
- P5: public product page, store and category pages.
- P6: print studio (A4 24-label sheet, store card) with mPDF.
- P7 (basic): home, how-it-works, pricing (from plans table), faq, terms/privacy/contact placeholders.
- P8: subscriptions and payments on a Mock gateway (HMAC webhook, idempotent, grace, auto-hide/restore).
- P9 (partial): ad placement rules, reports.

## Not done
- Filament admin panel (needs PHP ext-intl; not written because it could not be run or tested).
- Real gateway (Paymob/Fawry), invoice PDF, confirmation email.
- Drag-sort, Livewire QuickPriceEditor, QR studio page with live preview, other 3 print templates, background job for big sheets.
- Full design system / Tailwind components, real marketing copy and design, SEO/sitemap, Lighthouse tuning.
- Real-device checks: scanning printed codes, 3G performance, Google login against real credentials.

## To run
```
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan test
```
Set GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET for login, PAYMENT_MOCK_SECRET for the mock gateway.

## Round 8
Added: invoice PDF (after paid webhook) + subscription page, product drag-sort (SortableJS from CDN, JS not run in a browser here), QR studio (preview, default target), print templates shelf_talker/table_stand/poster, robots.txt, sitemap.xml, noindex on hidden/state pages, security headers. 76 tests pass.
Still not done: Filament admin (needs PHP intl), real Paymob/Fawry, confirmation email, phone QR scan, real Google login, MySQL, 3G test.

## MySQL run
Tests also run against MariaDB 10.11.9 (userspace, local port 3307): migrate:fresh --seed OK, 76/76 pass on both SQLite and MariaDB. Found and fixed one MySQL-only bug (products_count decrement below 0 on unsigned column). To repeat: set DB_CONNECTION=mysql DB_HOST DB_PORT DB_DATABASE DB_USERNAME env vars and run php artisan test. Not real MySQL 8, MariaDB is a close stand-in.

## Round 9: Filament admin (/admin)
Resources: Merchants (suspend/reactivate, edit, impersonate), Reports (reviewed/dismissed/hide content, moderators allowed), Payments (manual activation), Subscriptions, AdSlots, Plans, Settings, ActivityLog. Dashboard widgets: new merchants today, active, paying, revenue, scans today, % who updated a price in 7 days, completion funnel.
Sign-in is the normal /login flow (EnsureStaff middleware gates /admin); no separate Filament login. Panel RTL comes from APP_LOCALE=ar (Filament 5.12 has no ->direction()).
Impersonation: admin only, logged with the real admin as causer, red bar in the public layout with a leave button.
Deploy: run `php artisan filament:assets` (published assets are not committed). Needs ext-intl.
Tested on MariaDB with an intl PHP build: 81 pass. On a PHP without ext-intl the 4 admin-panel tests fail (Filament needs intl), the other 77 pass.
Funnel: step 3 = share_targets row written when a QR is created in the studio; step 4 = shared_at set by POST /dashboard/share (button on the dashboard).

## Round 10: confirmation email + design system pass
- Payment confirmation email (queued, invoice PDF attached), sent once per paid webhook.
- components.css: button, card, field, chip, notice/toast, modal, accordion, table, empty state, skeleton. Tokens only. Vite build works (`npm install && npm run build`); public/build is not committed.
- Layouts: marketing (header, mobile menu, footer, cookie banner), merchant (top bar, bottom nav), public pages on tokens.
- Marketing: home with the SRS section order (hero with phone mock, problem bubbles, 3 steps, 6 features, before/after, plans from the plans table, FAQ, CTA), how-it-works, pricing, examples (real stores only, empty state otherwise), faq, contact (reads settings contact_whatsapp / contact_email), report info page, terms/privacy placeholders. Testimonials section is left out on purpose (SRS: no fake content).
- Merchant: dashboard stats, price editor (grouped by category, search, changed highlight, sticky save-all, drag-sort per group), QR studio with live preview and colour pickers, print studio page for all 5 templates, categories and subscription on the new layout.
Not done: Livewire QuickPriceEditor (the editor is a plain form with JS), /styleguide page, Lucide set is a handful of inline icons, legal texts (need client), real photos/mock for hero, Lighthouse/LCP measurement, 320px audit across every page.

## Round 11
- Marketing hero now shows a shelf label with a real QR (generated server side) next to a phone mock; added a proof strip.
- Added /styleguide (noindex) with tokens and components.
- Still not done: Lucide icon set, Livewire editor, full 320px audit, Lighthouse/LCP, legal texts, real photos, real payment gateways, phone scan, real Google login.

## Round 12: optional external product link
- products.external_url (nullable, 500): "رابط خارجي (اختياري)" in the merchant add form and per row in the quick price editor (saved by the same bulk form; empty clears it). Validated url:http,https with Arabic messages.
- /p/{code} 302-redirects to the external URL when set (scan still tracked); renders the price page otherwise. Store page links those products out in a new tab.
- QR content is unchanged: QrService::qrUrlForProduct() always returns our /p/{code}?s=qr, so printed labels never break when the link changes or is removed.
- Admin: new read-only المنتجات resource (name, merchant, price, external link with tooltip, visibility), filter "ليهم رابط خارجي بس".
- Tests: ExternalProductLinkTest (8 tests): redirect when set, render when not, save/clear via quick editor, cross-merchant protection, Arabic validation message, valid link on create, store page linking, QR stays our URL. Full suite: 96 passed, 1359 assertions.
- Not done: no per-product edit screen (links are edited in the quick editor only); the merchant's external site is not fetched/validated beyond URL shape.

## Round 13: admin merchant edit mass-assignment
- Merchant: status and is_verified added to $fillable (only the admin MerchantResource form writes them; onboarding and merchant forms use explicit keys).
- Tests added to AdminPanelTest: merchant edit saves status + verification, plan edit, ad-slot edit, setting edit; every_admin_page_renders now includes /admin/products. Full suite: 100 passed, 1383 assertions.

## Round 14: merchant panel redesign
- Right-hand sidenav (RTL) from 900px up: store name, current plan chip, six sections, active one marked. Under 900px the top bar and bottom nav stay.
- Prices page: «منتج جديد» button at the top opens the add form in a dialog; sticky toolbar with search, category chips (with counts) that combine with search, top «حفظ كل الأسعار» (desktop) or the bottom save bar (mobile); category shown on every row; Arabic empty state. Rows are one line on desktop. No data behaviour changed.

## Round 15: add-product feedback
- Successful add flashes a green «اتضاف المنتج: <name>» notice; the page reloads so the product is in the list. Failed add reopens the dialog with the error inside it and the typed values kept (limit error too).
