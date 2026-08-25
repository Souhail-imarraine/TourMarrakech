# Marrakech Discovery

An SEO-first tourism platform for Marrakech, built to the specification in
[docs/MASTER-PROMPT.md](docs/MASTER-PROMPT.md). This repository covers **phases 1–3** of
that roadmap: foundation, content types and the blog/SEO engine, plus the public front
end and a read-only API.

## Stack

| | |
|---|---|
| Framework | Laravel 12.65 (PHP 8.2) |
| Admin | Filament v5 (Livewire 4) |
| Front end | Blade + Tailwind CSS 4 + Alpine.js, built with Vite |
| Database | MariaDB 10.4 |
| Packages | spatie: permission, medialibrary, translatable, sluggable |

**Why Laravel 12 and not 13:** Laravel 13 requires PHP ^8.3; this machine runs PHP
8.2.12 (XAMPP). Laravel 12 is actively maintained and supports PHP ^8.2. Upgrading PHP
to 8.3+ would allow a move to Laravel 13 with no application changes.

## Local setup

The database runs as a **dedicated MariaDB instance on port 3307**, with its data
directory at `D:\marrakech-db\data`. This is not the usual XAMPP setup: the `C:` drive
was full, and XAMPP's default data directory lives there, so a separate instance was
created rather than modifying the existing one or touching any existing databases.

```bash
# 1. Start the database (nothing else uses port 3307)
"C:\xampp\mysql\bin\mysqld.exe" --defaults-file=D:\marrakech-db\data\my.ini \
    --datadir=D:\marrakech-db\data --port=3307 --standalone

# 2. Install dependencies
composer install
npm install

# 3. Migrate and seed
php artisan migrate:fresh --seed

# 4. Run
php artisan serve      # http://127.0.0.1:8000
npm run dev            # or: npm run build
```

Composer and npm caches are redirected to `D:\dev-cache\` for the same disk-space reason.

**Admin:** `/admin` — `admin@marrakech.test` / `password` (development credentials;
change before deploying anywhere).

**MariaDB `tmpdir`:** the instance config sets `tmpdir=D:/marrakech-db/tmp`. MariaDB writes
sort buffers and temporary tables to the system temp directory by default, which on this
machine is on a full `C:` drive — the symptom is `errno 28 "No space left on device"`
during test runs that create temp tables, even though the datadir has plenty of room.

## Architecture

Modular monolith. Domain code is grouped by bounded context under `app/Domain/`, so a
module can later be extracted without unpicking it from the rest:

```
app/Domain/
├── Activities/  Places/  Tours/  Dining/  Lodging/  Events/  Blog/
├── Catalog/     Category, Location, Tag
├── Seo/         SeoMetadata, SeoResolver, SchemaBuilder, Redirect
└── Shared/      ContentModel, concerns, Faq, Review, ContentLink
```

Every content type extends `App\Domain\Shared\Models\ContentModel`, which supplies the
contract the rest of the application works against — `contentType()`, `url()`,
`featuredImageUrl()`, `cardRelations()`, publishing scopes, SEO and taxonomy relations.
Cards, search, sitemaps, breadcrumbs, JSON-LD and the internal-linking engine are all
written against that contract, so adding an eighth content type does not mean editing
any of them.

### Deliberate deviations from the master prompt

1. **`accommodations` with a `kind` column** instead of separate `hotels` and `riads`
   tables. A riad is a lodging type; two near-identical tables would duplicate every
   column, policy, admin screen and SEO path — the duplication §37 forbids. Public
   `/riads` and `/hotels` routes are preserved by scoping on `kind`, and a riad reached
   through the wrong path 301s to its canonical URL.
2. **Media library instead of per-type image tables.** One conversion pipeline for every
   content type rather than seven bespoke `*_images` tables.
3. **Translations as JSON columns** (spatie/laravel-translatable) rather than a
   `translations` table. Adding French later means adding keys, never a migration.
4. **English served unprefixed** (`/things-to-do`), other locales prefixed (`/fr/…`).
   Serving the primary language at both `/` and `/en/` splits signals between two URLs
   for the same content.
5. **`search_text` maintained by the model, not a generated column.** MariaDB 10.4
   crashes when a FULLTEXT index is placed on a generated column — verified the hard way
   on this machine. The plain column is also portable to MySQL 8.
6. **Translatable attributes are flattened in `attributesToArray()`**
   (`App\Domain\Shared\Concerns\FlattensTranslations`). spatie returns the plain string
   from `$model->title` but leaves array output as the raw locale map, and Filament fills
   its forms from `attributesToArray()` — so without this, every translatable field on
   every edit screen receives an array instead of a string. Applied once via a trait on
   all nine translatable models rather than per field, because a per-field fix is one
   omission away from a 500. Writes are unaffected: assigning a string still goes through
   spatie's setter, which preserves other locales (there is a test for exactly that).

## Content integrity

Two rules are enforced in code, not just documented:

- **No invented ratings or reviews.** Seeded content leaves `rating` and `review_count`
  null; cards and detail pages hide the rating block when absent; and `AggregateRating`
  JSON-LD is emitted only from reviews a human marked verified. There are tests for all
  three.
- **Prices are indicative until verified.** Seeded prices are starting values for
  editors. `price_checked_at` and `verified_at` stay null until someone checks them, and
  the public page only claims verification when those dates are set.

Imagery is generated placeholder art (`app/Support/PlaceholderImage.php`) — abstract
gradients in the city's palette, not anything posing as a photograph. Uploading a real
image in the admin takes precedence automatically.

### Photography

```bash
php artisan images:fetch --type=places --delay=3
```

Downloads openly-licensed photographs from Wikimedia Commons and records the attribution
in `image_credits`. Only CC0, CC BY, CC BY-SA and public-domain files are accepted;
NonCommercial and NoDerivatives are rejected, the latter because the image pipeline
resizes. Attribution is rendered wherever the licence requires it, so no image is ever
displayed on terms we have not met.

**Known limitation:** Wikimedia rate-limits per IP and returned HTTP 429 for every bulk
run from this network, even at an eight-second interval, while single requests succeeded.
The command is idempotent and reports transport failures separately from "nothing
suitable found", so it can simply be re-run — from a different connection if necessary —
and will fill in progressively. Until then the generated placeholders remain in place.
Raise `--delay` if you see 429s.

## Testing

```bash
php artisan test
```

100 tests / 516 assertions, run against MariaDB (not SQLite — the schema uses FULLTEXT
indexes and enums SQLite cannot create, so a SQLite run would not test the real schema).
Coverage includes public routes, draft and scheduled content visibility, canonical URL
redirects, SEO metadata on every page type, JSON-LD validity and typing, sitemap
inclusion rules, 301/410 redirects, RBAC, admin **edit** forms for every content type,
the API, and per-page query budgets.

Admin coverage deliberately opens edit forms, not just listings: listing pages render
perfectly well while every edit screen is broken, so listings alone prove very little.

## Phase 4

Built: the interactive `/map` (filterable by type and neighbourhood, filter state in the
URL so views are shareable, points served from a cached JSON feed after first paint),
faceted search with audience and price filters and facet counts, `/saved` guest
favourites, the review system, and the itinerary builder.

**Itineraries** (`/itineraries`) are curated day-by-day plans — 1, 2, 3 and 5 days, plus
family and budget variants. Each stop is a polymorphic reference to a Place, Activity,
Tour or Restaurant rather than a copy of it, so every step is an internal link and its
price and duration stay in step with the page it points at. Time and cost totals are
computed by `ItineraryItemObserver` from those linked records, which is why the budget
plan is genuinely the cheapest rather than merely labelled that way — there is a test
asserting exactly that. Steps may also be plain text for instructions with no page behind
them.

Reviews are what unlock every rating in the UI. Submissions arrive unverified and
unpublished; `ReviewObserver` recomputes a item's `rating` and `review_count` from
**verified** reviews only — the same rule `SchemaBuilder::aggregateRating()` applies — so
the number a visitor reads and the number in the structured data cannot diverge. With no
qualifying reviews both columns are null, and the rating blocks disappear rather than
showing "0.0".

## Not yet built

Partner portal, bookings/leads/WhatsApp, Redis and queue workers, analytics, audit logs,
the admin SEO score, and the security/accessibility/Lighthouse audits.
# TourMarrakech
