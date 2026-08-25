# Deploying to shared hosting (cPanel)

`DEPLOYMENT.md` targets a VPS — Redis, Supervisor, Nginx. Shared hosting has none of those.
This guide is the cPanel path.

The good news is that this application already runs without any of them: cache, sessions
and the queue are all backed by MySQL, and nothing in the code calls Redis directly or uses
cache tags. The work is mostly plumbing, plus **one thing that fails silently if you skip
it** — see step 8.

---

## What you give up

Be clear about this before buying a plan:

| | VPS | Shared hosting |
|---|---|---|
| Queue worker | Supervisor, always running | Cron, once a minute |
| Cache | Redis (fast, in memory) | MySQL table |
| Full-text search | Fast | Slower as content grows |
| Image conversions | Immediate | Slow, and may hit CPU limits |
| Deploy | `git pull` | Upload files |

For a site of this size — under a hundred pages, a few hundred visitors a day — shared
hosting is genuinely fine. Revisit it when traffic grows or image processing starts timing
out.

---

## 1. Check the host before you buy

Ask support, or check in cPanel, for all of these:

- **PHP 8.2 or newer** (this project requires `^8.2`). PHP 8.3 is fine.
- **MySQL 5.7+ or MariaDB 10.3+**
- **SSH access** — not strictly required, but without it steps 4 and 7 get painful.
- **Cron jobs** — required. Without cron, no email is ever sent (step 8).
- **The ability to set a domain's document root**, or at least to create symlinks.
- PHP extensions: `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `ctype`,
  `json`, `bcmath`, `fileinfo`, `curl`, `zip`, `gd`, `exif`.

If the host cannot offer cron or PHP 8.2, pick a different host. Those are not negotiable.

---

## 2. Build everything locally first

Shared hosting usually has no Node and often no Composer. Prepare on your own machine:

```bash
# Front-end assets. The site reads public/build, never resources/css directly.
npm run build

# Production dependencies only — no PHPUnit, no Pint, roughly half the size.
composer install --no-dev --optimize-autoloader
```

Do **not** run `npm run dev` or leave a `public/hot` file in place; if that file is
uploaded, every asset URL points at `localhost` and the site loads unstyled.

---

## 3. Decide where Laravel lives

cPanel serves `public_html`. Laravel's entry point is `public/index.php`, and everything
else — `.env`, `app/`, `vendor/` — must stay **outside** the web root. A `.env` that can be
downloaded over HTTP hands over your database and app key.

**Option A — set the document root (do this if you can).**

In cPanel → Domains, point the domain's document root at `/home/USER/marrakech/public`.
Upload the whole project to `/home/USER/marrakech/`. Nothing else to change; this is the
clean setup.

**Option B — the `public_html` split (when the host will not move the root).**

```
/home/USER/
├── marrakech/          ← everything except public/
│   ├── app/  bootstrap/  config/  database/  resources/
│   ├── routes/  storage/  vendor/  artisan  .env
└── public_html/        ← contents of public/
    ├── index.php       ← edit the two paths below
    ├── .htaccess  build/  css/  js/  fonts/  images/
```

Then edit `public_html/index.php`, changing the two `__DIR__` paths:

```php
require __DIR__.'/../marrakech/vendor/autoload.php';

$app = require_once __DIR__.'/../marrakech/bootstrap/app.php';
```

Keep `public/.htaccess` — it ships with the project and drives the pretty URLs.

---

## 4. Upload

Over SSH (fast):

```bash
# From your machine. Exclude what the server neither needs nor should have.
rsync -avz --delete \
  --exclude='.git' --exclude='node_modules' --exclude='tests' \
  --exclude='.env' --exclude='storage/logs/*' \
  ./ USER@HOST:/home/USER/marrakech/
```

Over FTP: zip the project, upload the single archive, and extract it with cPanel's File
Manager. Uploading `vendor/` file by file over FTP takes hours and frequently corrupts a
file or two — always send an archive.

For scale, measured on this project: `vendor/` is **129 MB** even after `--no-dev`, and
`public/build` is **1.2 MB**. The bulk of what you upload is dependencies, and nearly all
of the file *count* is too — which is what the inode limit at the bottom of this page is
about.

---

## 5. Create the database and the `.env`

In cPanel → MySQL Databases, create a database and a user, and grant that user all
privileges on it. Note the names — cPanel prefixes them, e.g. `cpuser_marrakech`.

Create `.env` in the project root (**not** in `public_html`):

```ini
APP_NAME="Marrakech Discovery"
APP_ENV=production
APP_KEY=                       # generated in step 6
APP_DEBUG=false                # never true in production
APP_URL=https://yourdomain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cpuser_marrakech
DB_USERNAME=cpuser_dbuser
DB_PASSWORD=the-password-you-set

# All MySQL-backed: no Redis on shared hosting.
CACHE_STORE=database
SESSION_DRIVER=database
QUEUE_CONNECTION=database

SESSION_SECURE_COOKIE=true     # HTTPS only, after step 9

# Real SMTP. Without this nothing is delivered — see step 8.
MAIL_MAILER=smtp
MAIL_HOST=smtp.yourprovider.com
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="hello@yourdomain.com"
MAIL_FROM_NAME="${APP_NAME}"
```

`APP_DEBUG=false` matters more than it looks. With it on, any error page prints the stack
trace, file paths, and often database credentials to whoever triggered it.

---

## 6. First-run commands

Over SSH, from the project root:

```bash
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --force        # only on a brand-new site; it writes demo content
php artisan storage:link

# Caches. Run these last: they read the final config and routes.
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

**No SSH?** cPanel's "Terminal" does the same job. If the host offers neither, most cPanel
plans expose a PHP CLI path you can use in a one-off cron job — set the cron to run
`/usr/local/bin/php /home/USER/marrakech/artisan migrate --force`, let it fire once, then
delete it.

---

## 7. Permissions

```bash
chmod -R 775 storage bootstrap/cache
```

If the site returns a 500 immediately after deploying, this is the first thing to check —
`storage/logs/laravel.log` will say "failed to open stream: Permission denied".

`storage:link` creates a symlink. Some hosts disable symlinks; if so, the fallback is to
point `FILESYSTEM_DISK` at a directory inside the web root, or ask support to enable them.

---

## 8. Cron — the step that silently loses you money

`LeadReceived` and `ConfirmNewsletterSubscription` are both `ShouldQueue`, and
`QUEUE_CONNECTION=database`. That means sending an email only *queues a row* in the `jobs`
table. Something has to come along and run it.

With no worker, the outcome is quiet and expensive:

- enquiry emails never reach you — the lead is saved, but nobody is told
- **nobody can ever subscribe to the newsletter**, because the confirmation link lives in an
  email that is never sent

In cPanel → Cron Jobs, add one running **every minute**:

```
* * * * * /usr/local/bin/php /home/USER/marrakech/artisan queue:work --stop-when-empty --max-time=55 >> /dev/null 2>&1
```

`--stop-when-empty` lets the process exit once the queue drains, so it never becomes a
long-running process the host will kill. `--max-time=55` guarantees it ends before the next
minute's run starts.

Confirm the PHP binary path with `which php` — on many hosts it is
`/usr/local/bin/ea-php82` rather than `/usr/local/bin/php`, and the wrong path fails
silently.

**If the host truly has no cron**, set `QUEUE_CONNECTION=sync` instead. Mail is then sent
during the request itself: slower for the visitor, but delivered. That trade is far better
than losing every lead.

---

## 9. HTTPS

cPanel → SSL/TLS Status → Run AutoSSL. Once the certificate is live, force HTTPS by adding
this to the top of `public_html/.htaccess`, inside the existing `<IfModule mod_rewrite.c>`:

```apache
RewriteCond %{HTTPS} !=on
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

Then set `SESSION_SECURE_COOKIE=true` in `.env` and re-run `php artisan config:cache`.

The `Strict-Transport-Security` header this project sends is emitted only over a real HTTPS
connection — see `app/Http/Middleware/SecurityHeaders.php` — so it starts working by itself
once the certificate is in place.

---

## 10. Check it actually works

```bash
curl -I https://yourdomain.com                 # 200, and security headers present
curl -I https://yourdomain.com/.env            # MUST be 403 or 404 — never 200
```

Then, in a browser:

- the home page is styled — if it is not, `public/build` did not upload
- `/admin` logs in
- submit the contact form, wait a minute, confirm the email arrives
- `/sitemap.xml` lists real URLs on your domain, not `127.0.0.1`

And immediately: **change the seeded passwords.** `admin@marrakech.test` / `password` is in
the seeder and is public knowledge.

---

## 11. Deploying an update later

```bash
# Locally
npm run build
composer install --no-dev --optimize-autoloader

# Upload, then on the server
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Always re-run the cache commands after changing `.env` or any file in `config/`. A cached
config ignores edits to `.env` entirely, which produces the maddening bug where the site
insists on using settings you have already changed.

---

## Things that will bite you on shared hosting

- **`config:cache` and `.env`** — as above. Changed `.env`, nothing happened? Re-cache.
- **`public/hot`** — if this file exists on the server, every asset points at `localhost`.
  Delete it.
- **Case sensitivity** — Windows does not care about `Post.php` vs `post.php`; Linux does.
  A missing class on the server but not locally is almost always this.
- **`max_execution_time`** — image conversions on a large upload can exceed it. Upload
  images already resized where you can.
- **Inodes** — cheap plans cap the *number* of files, not just the disk space. `vendor/`
  alone is **17,046 files** on this project. Entry-level plans are often capped around
  50,000–100,000 inodes, so this is a real fraction of the allowance before you have
  uploaded a single photo. Check the limit before buying.
- **Sending mail from the host's own server** — shared IPs land in spam. Use a real
  provider (Mailgun, Postmark, Brevo, SendGrid) rather than the host's `mail()`.
