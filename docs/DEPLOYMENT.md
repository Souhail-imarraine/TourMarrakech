# Deployment

Production setup for a single VPS (master prompt §46). Everything here has been written
against the application as it actually is — where something is not yet wired up, it says
so rather than pretending.

> Deploying to cPanel shared hosting instead? Use [SHARED-HOSTING.md](SHARED-HOSTING.md).
> None of the Redis, Supervisor or Nginx setup below applies there.

## Stack

| | |
|---|---|
| Web | Nginx + PHP-FPM 8.2+ |
| Database | MySQL 8 or MariaDB 10.6+ |
| Cache / queue | Redis |
| Process manager | Supervisor (queue workers) |
| Scheduler | Cron, one entry |
| TLS | Let's Encrypt, optionally behind Cloudflare |

## 1. Environment

Copy `.env.example` to `.env` and set at minimum:

```dotenv
APP_ENV=production
APP_DEBUG=false            # never true in production; it leaks configuration
APP_URL=https://your-domain.com
APP_KEY=                   # php artisan key:generate

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=marrakech_tourism
DB_USERNAME=marrakech
DB_PASSWORD=               # a long random password, not reused anywhere

# Redis is what makes cache tags and queued work possible (§20, §34).
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=
REDIS_PORT=6379
CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

MAIL_MAILER=smtp           # required: enquiry alerts and newsletter opt-in both send mail
MAIL_HOST=
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=hello@your-domain.com

WHATSAPP_NUMBER=           # leave empty to hide every WhatsApp button
GA4_MEASUREMENT_ID=        # analytics only loads in production, and only if set
CLARITY_PROJECT_ID=
GOOGLE_SITE_VERIFICATION=
```

**`.env` is never committed.** It is in `.gitignore` and must stay there.

### Why Redis matters here

The application runs on the database cache driver in development because Redis is
awkward to install on Windows. That works, but two things only become correct with Redis
in production: cache **tags** (used to invalidate related-content and navigation caches
selectively rather than flushing everything), and a queue that survives a request ending.
Enquiry notifications and newsletter confirmations are queued — on the `sync` driver they
run inside the web request, so a slow mail server becomes a slow page.

## 2. Deploy

```bash
git pull origin main

composer install --no-dev --optimize-autoloader
npm ci && npm run build

php artisan migrate --force
php artisan storage:link

# Caches. Run these last; they read the final config and routes.
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

php artisan queue:restart      # workers must reload the new code
```

`php artisan optimize:clear` undoes all of the caching above if a deploy goes wrong.

## 3. Queue workers (Supervisor)

`/etc/supervisor/conf.d/marrakech-worker.conf`:

```ini
[program:marrakech-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/marrakech/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopwaitsecs=3600
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/marrakech/storage/logs/worker.log
```

```bash
supervisorctl reread && supervisorctl update && supervisorctl start marrakech-worker:*
```

`--max-time=3600` recycles workers hourly, which caps the damage from any slow memory
leak in a long-lived PHP process.

## 4. Scheduler

One cron entry runs everything Laravel schedules:

```cron
* * * * * cd /var/www/marrakech && php artisan schedule:run >> /dev/null 2>&1
```

## 5. Nginx

```nginx
server {
    listen 443 ssl http2;
    server_name your-domain.com;
    root /var/www/marrakech/public;

    index index.php;
    charset utf-8;

    # Long cache on fingerprinted build assets; Vite hashes the filenames.
    location ~* ^/build/.*\.(css|js|woff2?)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }

    location ~* \.(jpg|jpeg|png|webp|avif|svg|ico)$ {
        expires 30d;
        add_header Cache-Control "public";
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # Nothing below the document root is reachable, but be explicit.
    location ~ /\.(?!well-known).* { deny all; }

    gzip on;
    gzip_types text/css application/javascript application/json image/svg+xml;

    client_max_body_size 12M;   # admin image uploads
}
```

## 6. Backups

The database holds all content; `storage/app/public` holds uploaded images. Both need
backing up, and a backup nobody has restored is not a backup.

```bash
# Nightly, retained 30 days
mysqldump --single-transaction --routines marrakech_tourism \
  | gzip > /var/backups/marrakech-$(date +%F).sql.gz

find /var/backups -name 'marrakech-*.sql.gz' -mtime +30 -delete

# Uploads
rsync -a /var/www/marrakech/storage/app/public/ /var/backups/uploads/
```

Copy both off the machine — a backup on the same disk as the database protects against
nothing except accidental deletion.

## 7. After the first deploy

1. `php artisan db:seed --class=RoleSeeder` to create roles, then change the seeded admin
   password immediately — the seeded one is `password` and is meant for development only.
2. `php artisan images:fetch --delay=3` to replace placeholder art with openly-licensed
   photography (see the README for the rate-limit caveat).
3. Submit `https://your-domain.com/sitemap.xml` in Search Console.
4. Check `/robots.txt` resolves and disallows `/admin` and `/search`.

## Security checklist

- `APP_DEBUG=false` and `APP_ENV=production`
- Seeded passwords changed; unused staff accounts removed
- Database user limited to that one schema, not root
- HTTPS enforced — `AppServiceProvider` already forces the scheme in production
- Rate limits are in place on enquiries (5/10min), reviews (5/10min), newsletter (10/min)
  and the API (60/min); raise them only with a reason
- `storage/` and `bootstrap/cache/` writable by the web user, nothing else
