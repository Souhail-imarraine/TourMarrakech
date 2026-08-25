<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Generates the stand-in imagery used by seeded content.
 *
 * The project ships with no photography because none of it could be licensed here, and
 * putting someone else's Marrakech photos in a repository is not a decision to make
 * silently. These are deliberately abstract gradients in the palette of the city rather
 * than anything pretending to be a photograph — replace them by uploading real images in
 * the admin, which take precedence automatically via ContentModel::featuredImageUrl().
 */
final class PlaceholderImage
{
    /** Warm palettes sampled from the brand: terracotta, saffron, clay, dusk. */
    private const PALETTES = [
        [[214, 106, 46], [122, 45, 24]],
        [[233, 154, 62], [148, 66, 27]],
        [[196, 85, 29], [58, 44, 68]],
        [[168, 96, 62], [40, 54, 74]],
        [[222, 132, 74], [93, 40, 39]],
        [[120, 140, 110], [40, 60, 52]],
        [[201, 118, 88], [46, 36, 58]],
        [[236, 178, 96], [130, 74, 36]],
    ];

    /**
     * Writes a JPEG for the given slug and returns the public-relative path.
     *
     * Deterministic: the same slug always produces the same image, so re-seeding does not
     * shuffle the look of the site.
     */
    public static function make(string $slug, string $label, int $width = 1200, int $height = 800): string
    {
        $relative = "images/seed/{$slug}.jpg";
        $absolute = public_path($relative);

        if (file_exists($absolute)) {
            return $relative;
        }

        if (! is_dir(dirname($absolute))) {
            mkdir(dirname($absolute), 0755, true);
        }

        $image = imagecreatetruecolor($width, $height);
        $palette = self::PALETTES[abs(crc32($slug)) % count(self::PALETTES)];

        self::drawGradient($image, $width, $height, $palette[0], $palette[1]);
        self::drawArches($image, $width, $height, $slug);
        self::drawLabel($image, $width, $height, $label);

        imagejpeg($image, $absolute, 82);
        imagedestroy($image);

        return $relative;
    }

    /** @param array{int, int, int} $from @param array{int, int, int} $to */
    private static function drawGradient($image, int $width, int $height, array $from, array $to): void
    {
        // Diagonal blend, drawn one scanline at a time.
        for ($y = 0; $y < $height; $y++) {
            $ratio = $y / max(1, $height - 1);

            $colour = imagecolorallocate(
                $image,
                (int) ($from[0] + ($to[0] - $from[0]) * $ratio),
                (int) ($from[1] + ($to[1] - $from[1]) * $ratio),
                (int) ($from[2] + ($to[2] - $from[2]) * $ratio),
            );

            imagefilledrectangle($image, 0, $y, $width, $y, $colour);
        }
    }

    /** Suggestion of Moorish arches, varied by slug so images are not identical. */
    private static function drawArches($image, int $width, int $height, string $slug): void
    {
        $seed = abs(crc32($slug));
        $count = 3 + ($seed % 3);
        $overlay = imagecolorallocatealpha($image, 255, 255, 255, 108);
        $archWidth = (int) ($width / ($count + 1));
        $baseline = (int) ($height * 0.82);

        for ($i = 0; $i < $count; $i++) {
            $centreX = (int) ($archWidth * ($i + 1) + $archWidth * 0.15);
            $archHeight = (int) ($height * (0.30 + (($seed >> $i) % 5) / 40));

            imagefilledellipse($image, $centreX, $baseline - $archHeight, (int) ($archWidth * 0.8), $archHeight, $overlay);
            imagefilledrectangle(
                $image,
                (int) ($centreX - $archWidth * 0.4),
                $baseline - $archHeight,
                (int) ($centreX + $archWidth * 0.4),
                $baseline,
                $overlay
            );
        }
    }

    private static function drawLabel($image, int $width, int $height, string $label): void
    {
        $text = Str::upper(Str::limit($label, 26, ''));
        $white = imagecolorallocate($image, 255, 255, 255);
        $shadow = imagecolorallocatealpha($image, 0, 0, 0, 70);

        // Built-in bitmap font: no font file to ship, and legible at this size.
        $font = 5;
        $textWidth = imagefontwidth($font) * strlen($text);
        $x = (int) (($width - $textWidth) / 2);
        $y = (int) ($height * 0.88);

        imagestring($image, $font, $x + 1, $y + 1, $text, $shadow);
        imagestring($image, $font, $x, $y, $text, $white);
    }
}
