# Trilink Holdings — website & backend

Laravel 12 app for the Trilink Holdings property & vehicle classifieds site: the public website, a JSON API used by the site's JavaScript, the seller account area and the admin panel.

**Going live on cPanel:** see [DEPLOY.md](DEPLOY.md).

## Run it on your computer

```
cd backend
php artisan migrate:fresh --seed     # tables + categories, districts, packages, admin, 18 demo ads
php artisan serve                    # http://127.0.0.1:8000
```

- Admin panel: http://127.0.0.1:8000/admin (login from `ADMIN_EMAIL` / `ADMIN_PASSWORD` in `.env`)
- Emails (login codes, notices) are written to `storage/logs/laravel.log` while `MAIL_MAILER=log`. Live: SMTP from noreply@trilink.lk, see DEPLOY.md step 9.
- Tests: `php artisan test`

## Where things are

| Path | What |
|---|---|
| `routes/web.php` | All pages, `/api/*` endpoints, `/admin/*` routes |
| `routes/console.php` | Scheduled jobs: expire ads, reminders, cleanup |
| `app/Models/Listing.php` | Ads: search filters, publishing, the JSON shape sent to the browser |
| `app/Http/Controllers/SiteController.php` | Public pages (passes data to the page as `window.BOOT`) |
| `app/Http/Controllers/Api/` | Search, post an ad, offers/messages, OTP login, saved ads, my ads, contact |
| `app/Http/Controllers/Admin/` | Admin: dashboard, ads review, payments, users, messages, settings |
| `app/Services/` | `Notifier` (email now, SMS later via `NOTIFY_CHANNEL`), SMS gateway, login codes, photo resizing |
| `resources/views/site/` | Public pages (Blade). `layout.blade.php` is shared |
| `resources/views/admin/` | Admin panel pages |
| `public/js/` | Site JavaScript: `data.js` (reads `window.BOOT`), `core.js` (header, cards, saved ads, API helper), `pages/*.js` |
| `public/css/` | `style.css` + `pages.css` (site), `admin.css` |
| `database/seeders/` | `CatalogSeeder` (real categories/districts/packages), `AdminSeeder`, `DemoListingsSeeder` (sample ads, local only) |
| `deploy/` | `make-zip.php` (builds the cPanel upload), `public_html-index.php` |

## How an ad moves through the system

1. Seller posts on `/post-ad` → `POST /api/listings` → ad saved as **pending** (+ a pending payment for paid packages).
2. Admin reviews in **Ads**. Paid packages: record the payment, then approve (or both at once from Payments).
3. Approved ad is **live** for the package's number of days, then the scheduler marks it **expired**.
4. Buyers save ads, message sellers, and (Premium ads) make offers; sellers see them in **My Ads**.
