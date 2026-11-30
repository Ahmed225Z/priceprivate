# priceprivate ("السعر مش ع الخاص")

A Laravel app for Egyptian small shops. A merchant keeps one price list online, edits prices from a phone in seconds, and shares it through a **permanent link and a permanent QR code**. A customer scans the code and sees the current price right away, with no app and no sign-up.

> Branch note: this README describes the `instinct-work` branch. It is a working build against `SRS.md`, not a finished product. See [Known limits](#known-limits).

## The problem

Shop prices change often and printed price tags go stale. Reprinting is slow and costs money. Here the QR code on the shelf never changes. Only the price behind it does.

## Tech stack

| Part | Version (from `composer.lock` / `package.json`) |
|---|---|
| PHP | 8.2+ required by `composer.json`; developed and tested on 8.4 |
| Laravel | 12.73 |
| Filament (admin panel at `/admin`) | 5.12 |
| Livewire | 4.4 |
| Socialite (Google login, Facebook behind a setting) | 5.33 |
| QR generation (`endroid/qr-code`) | 6.1 |
| PDF print sheets and invoices (`mpdf/mpdf`) | 8.3 |
| Vite / Tailwind CSS | 7 / 4 |
| Database | SQLite (default, tests) or MySQL/MariaDB |

The UI is Arabic (Egyptian), right to left. Sortable drag-sorting loads SortableJS from a CDN.

## Project docs

- [PROJECT_SPEC.md](PROJECT_SPEC.md): what we build (scope, product).
- [SRS.md](SRS.md): how we build it and the task breakdown.
- [DEPENDENCIES.md](DEPENDENCIES.md): can a task start now or not. Open before any task.
- [CLAUDE.md](CLAUDE.md): rules, red lines and environment commands.

## Requirements

- PHP 8.2+ with `intl`, `mbstring`, `gd` (or imagick), `pdo_sqlite` and/or `pdo_mysql`. The admin panel and its tests need `intl`.
- Composer 2
- Node.js and npm (for `npm run build`)
- Optional: MySQL or MariaDB

## Install and run

```bash
git clone https://github.com/Ahmed225Z/priceprivate.git
cd priceprivate
git checkout instinct-work

composer install
cp .env.example .env
php artisan key:generate
php artisan filament:assets   # publishes the admin panel CSS/JS into public/ - without it /admin shows an unstyled spinner

touch database/database.sqlite      # only for the default SQLite setup
php artisan migrate --seed

npm install
npm run build

php artisan serve                    # http://127.0.0.1:8000
php artisan queue:work               # separate terminal, sends the payment confirmation email
```

After every `git pull` that touches the UI: `npm install && npm run build` (and `php artisan filament:assets` if Filament was updated; it runs automatically with `composer install/update`). If the admin ever renders as a bare white page with a loading arc, the published assets are missing or stale: run `php artisan filament:assets` then `php artisan optimize:clear`.

Seeding creates plans, ad slots, settings, an admin user (`admin@priceprivate.test`) and, in the `local` or `staging` environment, a demo merchant (`demo@priceprivate.test`, store slug `el-amana`).

Sign-in is **Google only**. There are no passwords. To log in with Google you need OAuth credentials (setup below). When the credentials are missing, the app shows a clear message on the login page instead of sending you to a Google error page.

**Local sign-in without Google:** with `APP_ENV=local`, the login page shows two dev-only buttons to sign in as the seeded demo merchant or the admin (`/dev/login/merchant`, `/dev/login/admin`). These routes are registered only in `local` and `testing` and return 404 in production.

### Google OAuth setup (Google Cloud Console)

1. Create a project in [Google Cloud Console](https://console.cloud.google.com/), then open **APIs & Services → OAuth consent screen**. Choose **External**, fill in the app name and support email, save, and add your Google account under **Test users**.
2. Open **APIs & Services → Credentials → Create Credentials → OAuth client ID**, application type **Web application**.
3. Under **Authorized redirect URIs** add `http://localhost:8000/auth/google/callback` (it must be `APP_URL` + the callback path `/auth/google/callback`; add the production URL there too when you deploy).
4. Copy the client ID and secret into `.env`:

   ```dotenv
   GOOGLE_CLIENT_ID=your-client-id
   GOOGLE_CLIENT_SECRET=your-client-secret
   GOOGLE_REDIRECT_URI=/auth/google/callback
   ```

5. Run `php artisan config:clear` so the new values are picked up (re-run `php artisan config:cache` in production). Signing in with a Google email that matches a seeded user logs into that account; any other Google email creates a new merchant account and goes to onboarding.

**Troubleshooting sign-in:** every failed Google callback is logged as a single safe line in `storage/logs/laravel.log`: an incident ID, the provider, the exception class, the HTTP status and the OAuth error code (e.g. `invalid_client`) — never the raw response body or exception message. The full detail (message and response body) is kept for 7 days under the cache key `oauth_incident:<id>`; read it with `php artisan tinker --execute='dump(Cache::get("oauth_incident:<id>"));'`. With `APP_ENV=local` the login page shows the same safe fields (error code, HTTP status, exception class) plus the incident ID; production shows just the generic message. On Windows/Laragon the most common cause is `cURL error 60`: download [cacert.pem](https://curl.se/ca/cacert.pem) and point `curl.cainfo` and `openssl.cafile` at it in the CLI `php.ini`, then restart the server. Also check that the redirect URI in Google Cloud matches `APP_URL` + `/auth/google/callback` exactly (`localhost` and `127.0.0.1` are different URIs, and mixing them also loses the session state cookie).

## Environment variables

Copy `.env.example` to `.env`. Never commit `.env`.

| Variable | Purpose |
|---|---|
| `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL` | Standard Laravel. `APP_KEY` comes from `key:generate`. |
| `APP_LOCALE`, `APP_FALLBACK_LOCALE` | Language. The UI is written for `ar`. |
| `DB_CONNECTION` | `sqlite` (default) or `mysql`. For MySQL also set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`. |
| `QUEUE_CONNECTION` | `database` by default. |
| `MAIL_MAILER` and `MAIL_*` | `log` by default, so emails are written to the log. |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | Google login. |
| `FACEBOOK_CLIENT_ID`, `FACEBOOK_CLIENT_SECRET`, `FACEBOOK_REDIRECT_URI` | Only if Facebook login is switched on in settings. |
| `PAYMENT_GATEWAY` | `mock` (default). No real gateway is implemented. |
| `PAYMENT_MOCK_SECRET` | HMAC secret for the mock gateway webhook. Set your own value. |

## Main features

- **Merchant**: Google login, onboarding, categories, products (image upload converted to WebP), bulk price editor with search and per-category drag-sort, product limit per plan, soft delete.
- **QR studio**: live preview, PNG/SVG download, default target (product, category or store), scan counting.
- **Print studio**: A4 label sheet, store card, shelf talker, table stand and poster, as PDF.
- **Public pages**: product page by code, store and category pages, reports (abuse) form, `robots.txt`, `sitemap.xml`, noindex on hidden or state pages, security headers.
- **Subscriptions and payments**: plans, subscription page, mock gateway with HMAC webhook (idempotent), grace period, auto-hide and restore of products, invoice PDF, queued confirmation email.
- **Admin (`/admin`, Filament)**: merchants (suspend, reactivate, impersonate with banner and log), reports, payments (manual activation), subscriptions, ad slots, plans, settings, activity log, health and funnel widgets. Admins see everything. Moderators see only Reports.
- **Marketing site**: home, how it works, pricing, examples, FAQ, contact, terms and privacy (placeholders), cookie banner, and `/styleguide` (noindex) listing the components.

## Screenshots

Taken from a local run against seeded demo data. Real pictures of the running app, not mockups.

| | |
|---|---|
| ![Home](docs/screenshots/home.png) Home | ![Product page](docs/screenshots/product-page.png) Public product page |
| ![Dashboard](docs/screenshots/merchant-dashboard.png) Merchant dashboard | ![Price editor](docs/screenshots/price-editor.png) Price editor |
| ![QR studio](docs/screenshots/qr-studio.png) QR studio | ![Admin](docs/screenshots/admin-dashboard.png) Admin dashboard |
| ![Styleguide](docs/screenshots/styleguide-mobile.png) Styleguide at 390px | |

## Tests

The suite has 84 tests. Four admin tests need PHP `intl`.

**SQLite (default, in memory, per `phpunit.xml`):**
```bash
php artisan test
```
Result seen here with a PHP build that had `pdo_sqlite` but no `intl`: all pass except the 4 admin tests. Run them on a PHP with both extensions to get the full suite.

**MariaDB / MySQL:**
```bash
mysql -e "CREATE DATABASE pp_test"
DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 DB_DATABASE=pp_test \
DB_USERNAME=root DB_PASSWORD= php artisan test
```
Result seen here on MariaDB 10.11.9: 84 passed (1311 assertions). Adjust host, port and credentials to your server.

## Known limits

Verified: the automated tests above and screenshots from a local run. **Not verified or not built:**

- Real payment gateways (Paymob/Fawry). Only the mock gateway exists.
- Scanning a printed code with a real phone.
- A real Google login (no credentials were available).
- MySQL 8 itself. Tests ran on MariaDB 10.11 as a stand-in.
- 3G speed, Lighthouse and LCP measurements, and a page-size check.
- SortableJS from the CDN was never run in a real browser session.
- Price editor is a plain form plus JS, not a Livewire component.
- Only about 10 inline icons, no full icon set. No 320px audit of every page.
- Terms and privacy are placeholders and need real legal text.
- No real photos or illustrations.

Status per round is kept in [INSTINCT_WORK.md](INSTINCT_WORK.md). The spec is [SRS.md](SRS.md) and [PROJECT_SPEC.md](PROJECT_SPEC.md). The original Arabic README is kept at `docs/README.ar-original.md`.

## ملخص بالعربي

«السعر مش ع الخاص» منصة للتجار الصغار في مصر: التاجر يعمل قائمة أسعار واحدة ويحدّثها من موبايله، ويطبع كود QR ثابت. الزبون يمسح الكود ويشوف السعر الحالي من غير تطبيق ولا تسجيل. المشروع Laravel 12 مع لوحة إدارة Filament وواجهة عربية RTL. التشغيل: `composer install` ثم `php artisan filament:assets` ثم `npm install && npm run build` ثم `php artisan migrate --seed` ثم `php artisan serve`. الاختبارات: 84 اختبار نجحوا على MariaDB. الدخول بجوجل فقط، والدفع الحقيقي (Paymob/Fawry) لسه ما اتعملش، ونصوص الشروط والخصوصية مكانها مؤقت. باقي الحدود في قسم Known limits.

## License

No license file is included in this repository.
