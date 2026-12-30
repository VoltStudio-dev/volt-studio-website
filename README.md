# Small Software Studio — Presentation Site + Two Working Demos

A one-person studio voice site (Bosnian default, English at `/en`) with two real,
self-contained demo systems (order management and a business dashboard/reports)
sharing one fictional dataset. No agency identity, no invented names, clients,
testimonials, statistics or target-company names. All real contact details are
placeholders, centralized in `config/site.php`.

## Local requirements

| Tool | Version |
|---|---|
| PHP | 8.5.13 |
| Composer | 2.8.12 |
| Node.js / npm | v22.23.3 / 10.9.9 |
| SQLite | 3.55.0 (via PHP `pdo_sqlite`) |

## Setup

```bash
composer install
npm install
cp .env.example .env        # then set APP_KEY: php artisan key:generate
php artisan migrate
php artisan db:seed --class=DemoSeeder   # demo data: 12 customers, 18 products, 54 orders, 24 expenses
```

Development — one command (server + queue worker + logs + Vite):

```bash
composer run dev
```

Or two terminals:

```bash
php artisan serve --host=127.0.0.1 --port=8000
npm run dev
```

Both processes must run: `npm run dev` starts the Vite dev server (port 5173)
that serves the React modules and hot reload; `php artisan serve` serves the
page on port 8000. If Vite is not running, the page falls back to the last
`npm run build` output (no hot reload).

Open <http://localhost:8000> (or <http://127.0.0.1:8000>).

## Placeholder replacement

All real contact details live in `config/site.php` (env-backed). Replace them
there (or via the `SITE_*` keys in `.env`):

| Key | `.env` | Default (`config/site.php`) |
|---|---|---|
| Studio name | `SITE_NAME` | `[STUDIO NAME]` |
| Person | `SITE_PERSON` | `[IME PREZIME]` |
| Email | `SITE_EMAIL` | `hello@example.com` |
| Phone (display) | `SITE_PHONE` | `+387 00 000 000` |
| Phone (link) | `SITE_PHONE_HREF` | `+38700000000` |
| Notify email | `SITE_NOTIFY_EMAIL` | `false` (DB + log only) |

`SITE_NOTIFY_EMAIL=true` makes new contact inquiries also send an email to
`config('site.email')`. Demo data is fictional by design (`@example.test`
emails, `+387 00 …` phones, generic `d.o.o.` company names).

## Demo data & reset

- Demo writes are gated by the `demo.enabled` config value (default `true`).
- Reset: `php artisan demo:reset` or `POST /demos/reset` (throttled 5/min).
- Re-seed from scratch: `php artisan migrate:fresh --seed`, then `php artisan db:seed --class=DemoSeeder`.

## Mail

Default `MAIL_MAILER=log` (nothing leaves the machine). To send real email,
set `MAIL_MAILER=smtp` (and `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`,
`MAIL_PASSWORD`) in `.env`, then set `SITE_NOTIFY_EMAIL=true`.

## Production build

```bash
npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Then serve the `public/` directory with any PHP-capable host (no SSR is used).

## Deployment notes

Production deployment (Hetzner CPX02, nginx + PHP-FPM, SQLite, Let's Encrypt,
nightly backups) is documented in **[DEPLOY.md](DEPLOY.md)**, with scripts and
templates in [`deploy/`](deploy/).

- SQLite database at `database/database.sqlite`; WAL mode is enabled for
  SQLite connections in `AppServiceProvider`.
- No authentication, queues, uploads, CAPTCHA or external font/CDN/analytics
  calls.

## Tests

```bash
php artisan test
npx tsc --noEmit
```
