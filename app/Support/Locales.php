<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Locale helpers shared by routing, the language switcher and hreflang output (§19).
 */
final class Locales
{
    /** @return list<string> */
    public static function enabled(): array
    {
        return array_values((array) config('marrakech.locales.enabled'));
    }

    public static function default(): string
    {
        return (string) config('marrakech.locales.default');
    }

    public static function isRtl(?string $locale = null): bool
    {
        return in_array($locale ?? app()->getLocale(), (array) config('marrakech.locales.rtl'), true);
    }

    public static function isMultilingual(): bool
    {
        return count(self::enabled()) > 1;
    }

    /** The URL prefix for a locale — empty for the unprefixed default. */
    public static function prefix(string $locale): string
    {
        if ($locale === self::default() && ! config('marrakech.locales.prefix_default')) {
            return '';
        }

        return $locale;
    }

    /**
     * The same path in every enabled locale, for hreflang tags.
     *
     * Built by swapping the leading locale segment rather than re-resolving the route,
     * so it works for any URL without every controller having to describe its own
     * alternates.
     *
     * @return list<array{locale: string, url: string}>
     */
    public static function alternates(?string $path = null): array
    {
        if (! self::isMultilingual()) {
            return [];
        }

        $path = trim($path ?? request()->path(), '/');
        $segments = $path === '' ? [] : explode('/', $path);

        // Drop a leading locale segment if there is one; what remains is language-neutral.
        if ($segments !== [] && in_array($segments[0], self::enabled(), true)) {
            array_shift($segments);
        }

        $rest = implode('/', $segments);

        return array_map(static function (string $locale) use ($rest): array {
            $prefix = self::prefix($locale);
            $target = trim($prefix.'/'.$rest, '/');

            return ['locale' => $locale, 'url' => url($target === '' ? '/' : $target)];
        }, self::enabled());
    }
}
