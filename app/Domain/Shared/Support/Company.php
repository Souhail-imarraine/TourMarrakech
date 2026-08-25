<?php

declare(strict_types=1);

namespace App\Domain\Shared\Support;

use App\Domain\Shared\Models\Setting;

/**
 * Who is behind the site.
 *
 * Google's quality guidelines and every visitor asking "can I trust these people" look for
 * the same thing: a real, reachable business. These details are editable in Admin →
 * Settings rather than committed to config, because they change (a new phone number, a
 * registration number that arrives later) and nobody should need a deploy for that.
 *
 * Everything is optional and nothing is invented. A field left blank is simply not
 * rendered — an address of "123 Example Street" would be worse than no address at all.
 */
class Company
{
    public const SETTING_KEY = 'company';

    /** @return array<string, string> */
    public static function all(): array
    {
        /** @var array<string, string> $stored */
        $stored = Setting::get(self::SETTING_KEY, []);

        return array_filter($stored, static fn ($v): bool => is_string($v) && trim($v) !== '');
    }

    public static function get(string $field): ?string
    {
        return self::all()[$field] ?? null;
    }

    public static function legalName(): string
    {
        return self::get('legal_name') ?? config('marrakech.brand.name');
    }

    public static function email(): ?string
    {
        return self::get('email');
    }

    public static function phone(): ?string
    {
        return self::get('phone');
    }

    /** A single-line postal address, built from whichever parts have been filled in. */
    public static function addressLine(): ?string
    {
        $parts = array_filter([
            self::get('address_street'),
            self::get('address_city'),
            self::get('address_postal'),
            self::get('address_country'),
        ]);

        return $parts === [] ? null : implode(', ', $parts);
    }

    /** @return array<string, string> Schema.org PostalAddress, or empty when unknown. */
    public static function postalAddress(): array
    {
        return array_filter([
            'streetAddress' => self::get('address_street'),
            'addressLocality' => self::get('address_city'),
            'postalCode' => self::get('address_postal'),
            'addressCountry' => self::get('address_country_code'),
        ]);
    }

    /** @return list<string> Profile URLs for schema.org sameAs. */
    public static function socialUrls(): array
    {
        $fromSettings = array_filter([
            self::get('facebook'),
            self::get('instagram'),
            self::get('tiktok'),
            self::get('youtube'),
            self::get('tripadvisor'),
        ]);

        // config keeps working for anything not yet moved into Settings.
        $fromConfig = array_filter((array) config('marrakech.brand.social'));

        return array_values(array_unique([...$fromSettings, ...$fromConfig]));
    }

    /**
     * Whether there is enough here for a visitor to make contact.
     *
     * Used to keep half-finished details out of the footer and out of structured data,
     * where a partial identity reads worse than none.
     */
    public static function isContactable(): bool
    {
        return self::email() !== null || self::phone() !== null;
    }
}
