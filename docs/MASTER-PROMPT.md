# MASTER PROMPT — Marrakech Tourism Platform

You are a senior Laravel architect, full-stack engineer, SEO engineer, UX/UI designer, database architect, and performance optimization expert.

Build a production-ready, scalable, secure and SEO-first tourism platform dedicated to **Marrakech, Morocco**.

The platform must help tourists discover Marrakech, understand the city, find activities and attractions, compare experiences, read useful guides, discover restaurants and accommodations, build itineraries, and eventually book or contact providers.

The project must be designed from day one for scalability, maintainability, high performance, excellent Core Web Vitals, and strong organic SEO.

---

# 1. TECH STACK

Use:

- Laravel latest stable version
- PHP latest stable version supported by Laravel
- MySQL or PostgreSQL
- Blade + Livewire where appropriate
- Tailwind CSS
- Alpine.js
- Vite
- Laravel Queues
- Laravel Scheduler
- Laravel Cache
- Redis-ready architecture
- Laravel Notifications
- Laravel Policies / Gates
- Laravel Form Requests
- Laravel API Resources
- Laravel Events / Listeners
- Laravel Jobs
- Laravel Observers where useful
- Laravel Filesystem
- Laravel Storage
- Laravel Scout-ready architecture
- PHPUnit / Pest
- Laravel Pint
- Laravel Sail/Docker-ready development environment

Do NOT create an unnecessarily complex microservices architecture.

Start with a **modular monolith**, but structure the code so that individual modules can later be extracted into services if necessary.

---

# 2. PROJECT OBJECTIVE

Create a complete tourism ecosystem for Marrakech.

Main objective:

"Help tourists discover everything they can do, see, eat and experience in Marrakech."

The website should cover:

- Things to do
- Tourist attractions
- Activities
- Tours
- Excursions
- Day trips
- Museums
- Monuments
- Palaces
- Gardens
- Souks
- Markets
- Restaurants
- Cafés
- Rooftops
- Hotels
- Riads
- Nightlife
- Spas
- Hammams
- Cooking classes
- Moroccan experiences
- Cultural experiences
- Adventure activities
- Desert excursions
- Camel rides
- Quad biking
- Hot-air balloon rides
- Day trips from Marrakech
- Atlas Mountains
- Ourika Valley
- Agafay Desert
- Essaouira trips
- Ouzoud Waterfalls
- Ait Ben Haddou
- Moroccan food
- Shopping
- Moroccan handicrafts
- Leather products
- Photography locations
- Family activities
- Couple activities
- Luxury experiences
- Budget activities
- Free activities

---

# 3. WEBSITE STRUCTURE

Create a clear information architecture.

Main navigation:

HOME

DISCOVER MARRAKECH

THINGS TO DO

TOURS & EXCURSIONS

PLACES

FOOD & RESTAURANTS

RIADS & HOTELS

SHOPPING

NIGHTLIFE

BLOG

TRAVEL GUIDE

ITINERARIES

MAP

---

# 4. CORE CONTENT TYPES

Create independent database models for:

## Activities

Fields:

- id
- category_id
- title
- slug
- short_description
- description
- excerpt
- featured_image
- gallery
- duration
- price_from
- price_to
- currency
- location
- latitude
- longitude
- address
- opening_hours
- phone
- website
- booking_url
- rating
- review_count
- difficulty
- minimum_age
- maximum_capacity
- best_time_to_visit
- included
- excluded
- meeting_point
- cancellation_policy
- status
- featured
- seo_title
- seo_description
- seo_keywords
- canonical_url
- schema_type
- published_at

---

## Places

Examples:

- Jemaa el-Fna
- Bahia Palace
- El Badi Palace
- Koutoubia Mosque
- Majorelle Garden
- Ben Youssef Madrasa
- Medina
- Mellah
- Souk Semmarine
- Le Jardin Secret
- Dar Si Said
- Maison de la Photographie

Fields should support:

- location
- coordinates
- opening hours
- admission price
- accessibility
- historical information
- visitor tips
- nearby attractions
- images
- SEO metadata

---

# 5. CATEGORIES

Build a hierarchical category system.

Example:

Activities

├── Adventure
│   ├── Quad Biking
│   ├── Camel Riding
│   ├── Hot Air Balloon
│   └── Buggy
│
├── Cultural
│   ├── Museums
│   ├── Historical Sites
│   ├── Medina
│   └── Moroccan Heritage
│
├── Food
│   ├── Cooking Classes
│   ├── Food Tours
│   └── Restaurants
│
├── Wellness
│   ├── Hammam
│   ├── Spa
│   └── Massage
│
├── Shopping
│   ├── Souks
│   ├── Leather
│   ├── Carpets
│   └── Handicrafts
│
├── Nature
│   ├── Atlas Mountains
│   ├── Gardens
│   └── Waterfalls
│
└── Nightlife

The category system must be dynamic and managed from the admin dashboard.

---

# 6. TOUR / EXCURSION SYSTEM

Create:

- Tours
- Day trips
- Multi-day trips
- Private tours
- Group tours
- Guided tours
- Self-guided tours

Each tour should support:

- itinerary
- duration
- price
- departure location
- destination
- transport
- guide
- included items
- excluded items
- itinerary stops
- gallery
- FAQ
- reviews
- availability
- booking/contact CTA

---

# 7. ITINERARY BUILDER

Create a system allowing visitors to discover itineraries such as:

1 Day in Marrakech

2 Days in Marrakech

3 Days in Marrakech

5 Days in Marrakech

7 Days in Marrakech

Budget Marrakech itinerary

Luxury Marrakech itinerary

Family Marrakech itinerary

Couples Marrakech itinerary

First-time Marrakech itinerary

The system should allow:

- adding places
- adding activities
- calculating estimated time
- calculating estimated cost
- displaying locations on a map
- generating an optimized daily plan

---

# 8. MAP SYSTEM

Create a map page containing:

- activities
- attractions
- restaurants
- hotels
- riads
- museums
- shopping
- nightlife

Use a map provider such as:

- OpenStreetMap
- MapLibre

Avoid unnecessary Google Maps API costs.

Each location must have:

- coordinates
- category
- title
- image
- short description
- link to detail page

---

# 9. BLOG / SEO CONTENT ENGINE

The blog must be one of the most important parts of the platform.

Create:

- Blog posts
- Authors
- Categories
- Tags
- Related posts
- Featured posts
- Reading time
- Table of contents
- FAQ
- Internal links
- Related activities
- Related places

Blog URLs:

/blog/{category}/{slug}

Example:

/blog/things-to-do/best-things-to-do-in-marrakech

---

# 10. SEO CONTENT STRATEGY

Create content around search intent.

Examples:

"Things to do in Marrakech"

"Best things to do in Marrakech"

"What to do in Marrakech"

"Best places to visit in Marrakech"

"Marrakech travel guide"

"Marrakech itinerary"

"Marrakech 3 day itinerary"

"Marrakech 5 day itinerary"

"Best restaurants in Marrakech"

"Best riads in Marrakech"

"Best souks in Marrakech"

"Marrakech Medina guide"

"Marrakech nightlife"

"Best activities in Marrakech"

"Best day trips from Marrakech"

"Marrakech desert tour"

"Agafay desert from Marrakech"

"Marrakech Atlas Mountains"

"Things to do in Marrakech with kids"

"Romantic things to do in Marrakech"

"Free things to do in Marrakech"

"Luxury things to do in Marrakech"

"Best time to visit Marrakech"

"How many days do you need in Marrakech?"

"Marrakech airport to Medina"

"Marrakech transportation guide"

"Marrakech travel tips"

Build a scalable keyword/content architecture rather than keyword stuffing.

---

# 11. PROGRAMMATIC SEO

Create SEO-friendly landing pages based on combinations of:

Location

Category

Activity

Audience

Budget

Duration

Season

Examples:

/marrakech/things-to-do

/marrakech/things-to-do/families

/marrakech/things-to-do/couples

/marrakech/things-to-do/budget

/marrakech/things-to-do/luxury

/marrakech/tours

/marrakech/day-trips

/marrakech/activities/quad-biking

/marrakech/activities/camel-riding

/marrakech/places

/marrakech/restaurants

/marrakech/riads

/marrakech/itineraries/3-days

Do NOT create thousands of thin pages.

Only generate indexable pages with genuinely useful unique content.

---

# 12. TECHNICAL SEO

Implement:

- Dynamic meta title
- Dynamic meta description
- Canonical URLs
- Open Graph
- Twitter Cards
- XML sitemap
- Sitemap index
- Image sitemap
- Robots.txt
- Breadcrumbs
- hreflang-ready architecture
- Clean URLs
- 301 redirects
- 404 page
- 410 support
- Pagination SEO
- Noindex controls
- Canonical controls
- Structured internal linking
- SEO-friendly pagination
- Lazy loading
- Responsive images
- WebP/AVIF
- Alt text
- Semantic HTML
- Schema.org JSON-LD

Schema types where appropriate:

- TouristAttraction
- LocalBusiness
- Restaurant
- Hotel
- Article
- BlogPosting
- BreadcrumbList
- FAQPage
- Event
- Product
- Review
- AggregateRating
- ItemList
- Organization
- WebSite
- WebPage

Never generate fake reviews or fake ratings.

---

# 13. INTERNAL LINKING ENGINE

Build an internal linking system.

Every content page should automatically recommend:

- Related activities
- Related places
- Related blog posts
- Nearby attractions
- Related categories
- Relevant itineraries

Example:

A page about "Jemaa el-Fna"

should automatically link to:

- Marrakech Medina
- Souks
- Food tours
- Rooftop restaurants
- Bahia Palace
- Koutoubia Mosque
- Things to do in Marrakech

Allow admins to manually override automatic recommendations.

---

# 14. SEARCH ENGINE

Create a global search system.

Search across:

- Activities
- Places
- Restaurants
- Hotels
- Tours
- Blog posts

Filters:

- category
- price
- duration
- location
- rating
- audience
- difficulty
- date

Make the search architecture scalable and Laravel Scout-ready.

---

# 15. ADMIN DASHBOARD

Build a professional dashboard.

Dashboard modules:

## Overview

- Visitors
- Content
- Activities
- Tours
- Blog posts
- Bookings/leads
- Popular pages
- SEO health
- Recent activity

## Content

- Pages
- Blog posts
- Categories
- Tags
- Authors
- Media

## Tourism

- Activities
- Places
- Tours
- Restaurants
- Hotels
- Riads
- Events
- Itineraries

## SEO

- Meta titles
- Meta descriptions
- Canonicals
- Redirects
- Sitemap
- Schema
- Index/noindex
- SEO score
- Broken links

## Users

- Admin
- Editor
- Author
- Partner
- Moderator

Implement Role-Based Access Control.

---

# 16. PARTNER SYSTEM

Prepare the architecture for future tourism businesses.

Partners could manage:

- Activities
- Tours
- Restaurants
- Riads
- Experiences

Partner dashboard:

- Profile
- Listings
- Images
- Availability
- Leads
- Bookings
- Reviews
- Analytics

Do not necessarily implement payments initially.

Build the architecture so Stripe/PayPal or another provider can be integrated later.

---

# 17. BOOKING / LEAD SYSTEM

Initially support:

- Contact provider
- WhatsApp
- Email
- Booking request

Later architecture should support:

- Online payments
- Availability
- Reservations
- Cancellation
- Refunds
- Coupons
- Commission

Create database structures that will not require a complete rewrite later.

---

# 18. WHATSAPP INTEGRATION

Add WhatsApp CTA buttons.

Example:

"Ask about this activity"

"Book via WhatsApp"

Automatically generate a message containing:

- activity name
- date
- number of people
- preferred language

Never expose private phone numbers unnecessarily.

---

# 19. MULTILINGUAL ARCHITECTURE

Prepare the website for:

English

French

Arabic

Spanish

Do NOT duplicate application logic.

Use translation-ready database architecture.

URLs should support:

/en/

/fr/

/ar/

/es/

Implement hreflang correctly.

English should be the primary SEO language if targeting international tourists.

---

# 20. PERFORMANCE

Target:

Lighthouse Performance: 95–100

SEO: 100

Accessibility: 95+

Best Practices: 95+

Optimize:

- database queries
- eager loading
- N+1 queries
- indexes
- caching
- Redis
- queues
- image optimization
- CSS
- JavaScript
- fonts
- HTML
- HTTP caching
- browser caching
- CDN compatibility

Use:

- route caching
- config caching
- view caching
- query caching where appropriate
- Redis
- queues for heavy operations

Do not load unnecessary JavaScript.

Prefer server-rendered HTML for SEO-critical pages.

---

# 21. IMAGE OPTIMIZATION

Create an image processing system.

Automatically generate:

- thumbnail
- small
- medium
- large
- WebP
- AVIF

Use responsive srcset.

Never serve a 5000px image when a 600px image is enough.

Use lazy loading below the fold.

Use eager loading for the main hero image.

---

# 22. DATABASE ARCHITECTURE

Use proper normalization.

Create migrations for:

users

roles

permissions

categories

activities

activity_images

places

place_images

tours

tour_itineraries

restaurants

hotels

riads

events

blog_posts

blog_categories

blog_tags

authors

media

reviews

favorites

itineraries

itinerary_items

leads

bookings

partners

seo_metadata

redirects

faqs

locations

translations

notifications

audit_logs

Create appropriate:

- foreign keys
- indexes
- composite indexes
- unique constraints
- soft deletes where appropriate

---

# 23. SECURITY

Implement:

- CSRF
- XSS protection
- SQL injection prevention
- Mass assignment protection
- Authorization Policies
- Rate limiting
- Secure file uploads
- MIME validation
- Image validation
- Password hashing
- Email verification
- 2FA-ready architecture
- secure sessions
- secure cookies
- authentication throttling
- audit logs

Never trust user input.

---

# 24. SEO-FRIENDLY URL SYSTEM

URLs must be:

short

readable

stable

keyword relevant

Examples:

/things-to-do/marrakech

/activities/quad-biking-marrakech

/places/bahia-palace

/restaurants/moroccan-restaurants-marrakech

/blog/marrakech-travel-guide

Avoid:

/product?id=123

Avoid unnecessary parameters for indexable pages.

---

# 25. SEO ADMIN TOOLS

Create an SEO panel for every content item.

Fields:

SEO Title

Meta Description

Focus Keyword

Canonical URL

Robots

OG Title

OG Description

OG Image

Twitter Title

Twitter Description

Schema Type

Allow Indexing

Allow Following

Also calculate a basic SEO score based on:

- title length
- description length
- keyword presence
- heading structure
- image alt text
- internal links
- content length
- slug
- canonical
- schema

Do not pretend this score is Google's actual ranking score.

---

# 26. BLOG EDITOR

Create a professional editor supporting:

- headings
- paragraphs
- images
- galleries
- lists
- quotes
- tables
- FAQ
- CTA
- internal links
- external links
- embedded maps
- related activities
- related places

Automatically generate:

- table of contents
- reading time
- article schema
- breadcrumbs
- related content

---

# 27. CONTENT QUALITY

The platform must NOT rely on mass AI-generated thin content.

Every article must aim to provide:

- original information
- practical advice
- real locations
- useful prices where verified
- opening hours where verified
- transport information
- maps
- recommendations
- FAQs
- photos
- internal links
- first-hand/local insights where available

Add fields for:

- Last updated
- Author
- Reviewed by
- Source
- Verification date

This improves trust and content quality.

---

# 28. HOMEPAGE

Create a premium tourism homepage.

Sections:

Hero

"Discover Marrakech"

Search bar

"Find things to do"

Popular activities

Top attractions

Best tours

Popular neighborhoods

Food & restaurants

Marrakech experiences

Day trips

Travel guides

Latest blog posts

3-day itinerary

Interactive map

Newsletter

Footer

The homepage must be lightweight and fast.

---

# 29. USER EXPERIENCE

The website should be designed for tourists who are often using mobile phones.

Prioritize:

- mobile-first
- fast loading
- clear CTAs
- simple navigation
- large touch targets
- sticky search
- easy filtering
- maps
- directions
- WhatsApp CTA
- save/favorite functionality

Avoid:

- excessive animations
- heavy sliders
- autoplay video
- unnecessary popups
- huge JavaScript bundles

---

# 30. FAVORITES

Allow visitors to save:

- activities
- places
- restaurants
- tours
- blog posts

Initially support guest favorites through local storage/cookies.

Later support registered users.

---

# 31. NEWSLETTER

Create newsletter architecture.

Store:

- email
- language
- source
- subscription status
- consent timestamp

Use double opt-in architecture.

Do not send emails without consent.

---

# 32. ANALYTICS

Prepare integrations for:

- Google Analytics 4
- Google Search Console
- Microsoft Clarity
- server-side analytics if required

Admin dashboard should eventually display:

- traffic
- top pages
- organic traffic
- popular activities
- search queries
- conversion/leads

Do not compromise Core Web Vitals with analytics scripts.

---

# 33. SEO SITEMAPS

Generate separate sitemaps:

/sitemap.xml

/sitemaps/pages.xml

/sitemaps/activities.xml

/sitemaps/places.xml

/sitemaps/tours.xml

/sitemaps/restaurants.xml

/sitemaps/blog.xml

/sitemaps/images.xml

Only include indexable canonical URLs.

---

# 34. CACHING STRATEGY

Cache:

- categories
- popular activities
- popular places
- navigation
- homepage sections
- related content
- sitemap data

Invalidate caches automatically when content changes.

Use cache tags where supported.

---

# 35. API

Create a versioned API:

/api/v1/

Expose:

- activities
- places
- categories
- tours
- restaurants
- blog posts
- search

Use API Resources.

Apply:

- authentication where necessary
- rate limiting
- pagination
- filtering
- sorting

This API will allow future:

- mobile app
- React frontend
- external partners

---

# 36. TESTING

Write tests for:

- authentication
- authorization
- activities
- categories
- search
- SEO metadata
- sitemap
- API
- booking requests
- partner permissions
- redirects
- multilingual URLs

Use feature tests and unit tests.

---

# 37. CODE QUALITY

Follow:

- SOLID
- DRY
- clean architecture principles
- service classes where useful
- repositories only when justified
- DTOs where useful
- Form Requests
- Policies
- Events
- Jobs
- Resources
- strict validation

Avoid:

- massive controllers
- duplicated logic
- business logic inside Blade
- unnecessary repositories
- unnecessary abstractions

---

# 38. FOLDER / MODULE STRUCTURE

Organize the project logically.

Example:

app/

├── Domain/

│   ├── Activities/

│   ├── Places/

│   ├── Tours/

│   ├── Restaurants/

│   ├── Hotels/

│   ├── Blog/

│   ├── SEO/

│   ├── Bookings/

│   └── Users/

├── Http/

├── Models/

├── Services/

├── Jobs/

├── Policies/

└── Support/

Keep modules loosely coupled.

---

# 39. ADMIN SEO FEATURES

Admin should be able to:

- edit SEO title
- edit meta description
- edit slug
- change canonical
- noindex page
- add redirects
- edit schema
- upload OG image
- preview Google snippet
- preview social sharing
- see internal links
- see orphan pages
- see missing metadata

---

# 40. FUTURE MONETIZATION

Prepare the architecture for:

- affiliate links
- hotel affiliate programs
- tour commissions
- restaurant promotions
- featured listings
- premium partner accounts
- sponsored content
- booking commissions
- advertising
- digital travel guides

Do not make monetization intrusive.

---

# 41. SEO CONTENT CLUSTERS

Create pillar pages and supporting articles.

Example:

Pillar:

"Marrakech Travel Guide"

Supporting:

- Best time to visit Marrakech
- How many days in Marrakech
- Marrakech airport guide
- Marrakech transportation
- Where to stay in Marrakech
- Marrakech Medina guide
- Marrakech food guide
- Marrakech nightlife
- Marrakech safety tips
- Marrakech itinerary
- Marrakech day trips

Create strong internal links between these pages.

---

# 42. GEO SEO

Optimize for local search.

Create structured location data for:

- Medina
- Gueliz
- Hivernage
- Sidi Ghanem
- Palmeraie
- Kasbah
- Mellah
- Chrifia
- Agdal

Create useful neighborhood guides.

Example:

/marrakech/medina

/marrakech/gueliz

/marrakech/hivernage

Each page must contain genuinely useful unique information.

---

# 43. EVENT SYSTEM

Create events.

Examples:

- festivals
- cultural events
- exhibitions
- concerts
- markets
- seasonal events

Fields:

- title
- slug
- description
- venue
- start date
- end date
- price
- organizer
- website
- images
- location

Generate Event schema when appropriate.

---

# 44. WEATHER / SEASONAL CONTENT

Prepare pages and content for:

- Marrakech in January
- Marrakech in February
- Marrakech in March
- Marrakech in April
- Marrakech in summer
- Marrakech in winter
- Marrakech during Ramadan
- Marrakech during holidays

Avoid creating thin repetitive pages.

---

# 45. PERFORMANCE BUDGET

Set strict budgets:

Initial HTML response should be fast.

Minimize:

- JS
- CSS
- third-party scripts
- fonts
- images

Target:

LCP < 2.5s

INP < 200ms

CLS < 0.1

Use Lighthouse and PageSpeed Insights during development.

---

# 46. DEPLOYMENT

Prepare production deployment for:

- VPS
- Nginx
- PHP-FPM
- MySQL/PostgreSQL
- Redis
- Supervisor
- Queue workers
- Cron
- SSL
- Cloudflare

Create:

- production .env.example
- deployment documentation
- database backup strategy
- queue configuration
- scheduler configuration
- logging strategy

Never commit .env.

---

# 47. DEVELOPMENT PROCESS

Do NOT generate the entire application blindly in one step.

Build it incrementally.

PHASE 1:

Architecture

Database

Authentication

Roles

Admin foundation

Categories

Locations

SEO foundation

PHASE 2:

Activities

Places

Tours

Restaurants

Hotels/Riads

PHASE 3:

Blog

SEO engine

Internal linking

Sitemaps

Schema

PHASE 4:

Search

Filters

Map

Favorites

Itineraries

PHASE 5:

Partners

Leads

Booking architecture

WhatsApp

PHASE 6:

Performance

Caching

Image optimization

Redis

Queues

CDN

PHASE 7:

Testing

Security audit

SEO audit

Performance audit

Accessibility audit

---

# 48. IMPORTANT DEVELOPMENT RULE

Before writing code:

1. Explain the architecture.
2. Create the database ERD.
3. Explain relationships.
4. Explain route structure.
5. Explain modules.
6. Explain SEO architecture.
7. Explain caching strategy.
8. Explain authentication/authorization.
9. Explain deployment architecture.

Then implement the project **phase by phase**.

For every phase:

- list files to create
- list files to modify
- provide complete code
- explain why each important decision was made
- provide migration commands
- provide seed commands
- provide tests
- verify dependencies
- avoid breaking previous functionality

Never overwrite working functionality without explaining the impact.

---

# 49. FINAL QUALITY REQUIREMENT

The final platform should feel like a serious tourism company/product, not a basic Laravel CRUD application.

Prioritize:

1. SEO
2. Performance
3. UX
4. Content architecture
5. Scalability
6. Security
7. Maintainability
8. Accessibility
9. Internationalization
10. Future monetization

The final result should be capable of growing from:

100 pages

to

10,000+

useful pages

without destroying SEO, performance, or maintainability.

Do not create artificial pages simply to increase page count.

Every indexed page must provide genuine value to tourists.

Start by producing:

A. Complete architecture
B. Database ERD
C. Module structure
D. Route map
E. SEO architecture
F. Development roadmap
G. Phase 1 implementation plan

Do not start generating all application code until the architecture has been reviewed.