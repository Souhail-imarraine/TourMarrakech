<?php

declare(strict_types=1);

return [
    /*
     * Identity used in Organization / WebSite JSON-LD and social cards.
     */
    'brand' => [
        'name' => 'Marrakech Discovery',
        'tagline' => 'Discover the magic of Marrakech',
        'description' => 'Your trusted travel guide to Marrakech: activities, tours, places, '
            .'restaurants and riads, with practical local advice.',
        'logo' => 'images/brand/logo.svg',
        'default_share_image' => 'images/brand/share-default.jpg',
        'social' => [
            'facebook' => null,
            'instagram' => null,
            'tiktok' => null,
            'youtube' => null,
        ],
    ],

    /*
     * Legal pages.
     *
     * Bump `last_updated` whenever the privacy notice or terms change substantively — it
     * is shown on the page so a returning visitor can tell the policy has moved, and it is
     * the first thing asked for in a data-protection complaint.
     */
    'legal' => [
        'last_updated' => '2026-08-11',
        // Days an unconverted enquiry is kept before deletion. Stated in the notice, so
        // changing it here means changing a promise already made to visitors.
        'lead_retention_days' => 730,
    ],

    /*
     * The city itself. Used to centre maps and as the default geographic context for
     * structured data.
     */
    'city' => [
        'name' => 'Marrakech',
        'region' => 'Marrakech-Safi',
        'country' => 'MA',
        'country_name' => 'Morocco',
        'latitude' => 31.6295,
        'longitude' => -7.9811,
        'zoom' => 13,
        'timezone' => 'Africa/Casablanca',
    ],

    /*
     * Locales.
     *
     * English is served unprefixed and everything else under a path prefix. Serving the
     * primary language at both / and /en/ would split signals between two URLs for the
     * same content, so `prefix_default` stays false. Adding French later means moving
     * it into `enabled` — no schema or routing rewrite (master prompt §19).
     */
    'locales' => [
        'default' => 'en',
        'enabled' => ['en'],
        'planned' => ['fr', 'ar', 'es'],
        'prefix_default' => false,
        'rtl' => ['ar'],
        'names' => [
            'en' => 'English',
            'fr' => 'Français',
            'ar' => 'العربية',
            'es' => 'Español',
        ],
    ],

    /*
     * WhatsApp enquiries (§18).
     *
     * Kept in config and read from the environment so the business number is set once per
     * deployment and never appears in a template. Leave WHATSAPP_NUMBER empty and every
     * WhatsApp button disappears rather than rendering a broken link.
     */
    'whatsapp' => [
        'number' => env('WHATSAPP_NUMBER'),
        'greeting' => env('WHATSAPP_GREETING', 'Hello! I found you on Marrakech Discovery.'),
    ],

    /*
     * Analytics (§32). Each is optional; a blank id means the script is never loaded, so
     * an unconfigured site ships no third-party JavaScript at all.
     */
    'analytics' => [
        'ga4_id' => env('GA4_MEASUREMENT_ID'),
        'clarity_id' => env('CLARITY_PROJECT_ID'),
        'search_console_token' => env('GOOGLE_SITE_VERIFICATION'),
    ],

    'seo' => [
        // Google truncates around these lengths; the admin SEO score warns outside them.
        'title_max' => 60,
        'description_max' => 160,
        'description_min' => 70,
        'title_suffix' => ' | Marrakech Discovery',
    ],

    /*
     * Internal linking engine (§13). Weights decide how related two items are; a
     * shared category is the strongest signal, proximity the next.
     */
    'related' => [
        'limit' => 6,
        'radius_km' => 3.0,
        'weights' => [
            'shared_category' => 5,
            'same_location' => 4,
            'proximity' => 3,
            'shared_tag' => 2,
        ],
        'cache_ttl' => 3600,
    ],

    /*
     * Audience landing pages behind /things-to-do/{audience} (§11). Only combinations
     * with genuinely distinct content are listed — thin permutations are what §11
     * explicitly warns against.
     */
    'audiences' => [
        'families' => 'Things to do in Marrakech with kids',
        'couples' => 'Romantic things to do in Marrakech',
        'budget' => 'Budget things to do in Marrakech',
        'luxury' => 'Luxury experiences in Marrakech',
        'free' => 'Free things to do in Marrakech',
    ],
];
