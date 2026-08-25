<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Builds a srcset from the variants sitting next to an image (master prompt §21).
 *
 * `images:variants` writes `foo-400.webp`, `foo-800.webp` beside `foo.jpg`. This finds
 * whichever of those exist and produces the srcset. Where none exist it returns null and
 * the template falls back to the single original, so an image uploaded five minutes ago
 * still renders — it is just not yet optimised.
 *
 * Existence is checked on disk and memoised per request: 24 cards would otherwise mean
 * ~100 stat calls a page.
 */
final class ResponsiveImage
{
    /** Widths matching how content images are actually displayed: card, tile, hero. */
    private const WIDTHS = [400, 800, 1200];

    /** @var array<string, array{srcset: string, src: string}|null> */
    private static array $cache = [];

    /**
     * @return array{srcset: string, src: string}|null
     */
    public static function for(?string $path): ?array
    {
        if ($path === null || $path === '') {
            return null;
        }

        // Absolute URLs come from the media library, which does its own conversions.
        if (str_starts_with($path, 'http')) {
            return null;
        }

        return self::$cache[$path] ??= self::build($path);
    }

    /** Convenience for templates that only need the srcset attribute. */
    public static function srcset(?string $path): ?string
    {
        return self::for($path)['srcset'] ?? null;
    }

    /** @return array{srcset: string, src: string}|null */
    private static function build(string $path): ?array
    {
        $relative = ltrim($path, '/');
        $directory = dirname($relative);
        $stem = pathinfo($relative, PATHINFO_FILENAME);

        $entries = [];
        $largest = null;

        foreach (self::WIDTHS as $width) {
            $candidate = ($directory === '.' ? '' : $directory.'/')."{$stem}-{$width}.webp";

            if (is_file(public_path($candidate))) {
                $entries[] = asset($candidate)." {$width}w";
                $largest = $candidate;
            }
        }

        if ($entries === []) {
            return null;
        }

        return [
            'srcset' => implode(', ', $entries),
            // Fallback for browsers that ignore srcset: the largest variant, never the
            // unoptimised original.
            'src' => asset($largest),
        ];
    }
}
