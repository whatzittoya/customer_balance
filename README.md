# Point Member

Customer balance, vouchers and a member app for Quinos POS stores. Laravel 12, MySQL.

One install serves many stores:

* The **parent database** holds super admins, the store registry (`clients`), staff grants (`client_users`) and everything the customer app adds (themes, banners, tiers, vouchers, OTPs, sessions, announcements).
* Each **store** has its own Quinos POS database on the same MySQL server, reached with the same credentials (connection `pos`, switched per request from `clients.db_name`). The app reads `tbl_customers` and `tbl_point_transactions`, manages `tbl_employees`, and writes only `tbl_customers.email`. POS tables are never altered.

## Who does what

| Who | Where | What |
| --- | --- | --- |
| Super admin | `/admin` | Stores (name, slug, logo, POS database) and their staff in `tbl_employees`, including app access: none, cashier or admin. |
| Cashier | `/{slug}` | Customer list and balances, history, set a customer's e-mail, member QR codes (one or a zip), redeem vouchers. |
| Store admin | `/{slug}` | All of the above, plus vouchers, tiers, appearance (colours, banners, app icon), announcements and messages to one customer. |
| Customer | `/{slug}/app` | Installable web app: sign in with member code or name plus a 6-digit code by e-mail, then balance, member QR, vouchers, tier progress, notifications and history. |

Staff sign in with their POS name or code and PIN, but only with a grant from the super admin. Access is re-checked on every request.

## QR codes

`/{slug}/c/{token}` is the same format as the old Slim app: base64url(code) plus an HMAC over `clientId|code` signed with `POINT_APP_SECRET`. Staff signed in on the scanning phone land on the customer page; anyone else goes to the app sign-in with the code filled in.

* **Changing `POINT_APP_SECRET` or a store's slug breaks every printed QR code.**
* Voucher QR codes sign `v|clientId|voucherId|code`, so they can never pass as member codes.
* Member codes aren't unique in the POS: the oldest active customer with a code is the one it points to.

## Stores with their own POS computer (sync app)

When a store's Quinos POS runs on its own PC instead of this server, tick **Data comes from the store's own POS** on the client (usually with **Create a new, empty database**). The client page then offers **Download sync app (.zip)**: a small PHP app (`resources/sync-agent/`) pre-set with this server's API address and the store's key.

* Install it on the POS computer under XAMPP (`C:\xampp\htdocs\pointmember-sync`), open `http://localhost/pointmember-sync/`, and enter the POS MySQL login and database. It opens only on that computer and has no login.
* A Windows scheduled task runs `sync.php` every minute. The app's own settings decide whether that minute syncs: every N minutes, every N hours or daily at a set time. Sync can be switched on and off in the browser, and the browser shows a log.
* It pushes `tbl_customers`, `tbl_employees` and `tbl_point_transactions` (no photos). Each run sends only new or changed rows, by hash per row.
* The server (`/api/sync/*`, `App\Pos\PosSync`) upserts on the POS id, so a re-sent row overwrites itself instead of being duplicated. Deletions are not synced.
* **The POS owns staff.** For a synced store the super admin only sets access and can reset a PIN. A reset PIN holds until the PIN is changed in the POS.
* **A customer's e-mail set in Point Member is kept.** The POS e-mail only fills an empty one.
* **Rotate key** on the client page stops the installed app until the store gets the new zip. Copying only `data/preset.php` over the old one is enough.

## Deploy (cPanel)

1. Upload the project outside the web root and point the domain (or a symlink) at `public/`.
2. `composer install --no-dev --optimize-autoloader` (`vendor/` is not committed). The site needs PHP 8.2+ with gd, zip, pdo_mysql and fileinfo.
3. Copy `.env.example` to `.env`, fill it in, then `php artisan key:generate`.
4. `php artisan migrate --force`. On a database the Slim app already set up, the first migration only creates parent tables that are missing.
5. `php artisan config:cache route:cache view:cache`.
6. Make `storage/`, `bootstrap/cache/` and `public/uploads/` writable.
7. A fresh install opens `/admin/setup` to create the first super admin.

Uploaded images are re-encoded with GD into `public/uploads/{logos,banners,vouchers,appicons,icons}`; `public/uploads/.htaccess` stops scripts from running there.

## Local dev

```
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate
php artisan serve
```
