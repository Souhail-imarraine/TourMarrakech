<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Generates responsive WebP and AVIF variants for a source image (master prompt §21).
 *
 * Built for the hero, which is the LCP element on the busiest page: shipping one
 * desktop-sized file to a phone is the single most expensive mistake available on a
 * page like this. A phone gets ~40KB instead of ~250KB.
 *
 * AVIF is generated alongside WebP because it is typically 30-50% smaller again, and the
 * <picture> element falls back on its own if a browser cannot read it.
 */
class GenerateImageVariants extends Command
{
    protected $signature = 'images:variants
        {path : Public-relative path, e.g. images/photos/baground.webp}
        {--widths=640,960,1280,1920 : Comma-separated target widths}
        {--quality=72 : Encoder quality, 0-100}
        {--force : Overwrite variants that already exist}';

    protected $description = 'Generate responsive WebP/AVIF variants for an image';

    public function handle(): int
    {
        $relative = ltrim((string) $this->argument('path'), '/');
        $source = public_path($relative);

        if (! is_file($source)) {
            $this->error("No such file: {$relative}");

            return self::FAILURE;
        }

        $image = @imagecreatefromstring((string) file_get_contents($source));

        if ($image === false) {
            $this->error('That file is not a readable image.');

            return self::FAILURE;
        }

        $sourceWidth = imagesx($image);
        $sourceHeight = imagesy($image);
        $quality = (int) $this->option('quality');

        $this->components->info("Source {$sourceWidth}×{$sourceHeight}, ".$this->size(filesize($source)));

        $directory = dirname($source);
        $stem = pathinfo($relative, PATHINFO_FILENAME);

        $widths = array_filter(
            array_map('intval', explode(',', (string) $this->option('widths'))),
            // Never upscale: a 1920 variant of a 1766 source is bytes with no detail.
            fn (int $w): bool => $w > 0 && $w <= $sourceWidth
        );

        if ($widths === []) {
            $this->components->warn('Every requested width is larger than the source; nothing to do.');

            return self::SUCCESS;
        }

        $avifSupported = (bool) (gd_info()['AVIF Support'] ?? false);

        foreach ($widths as $width) {
            $height = (int) round($sourceHeight * ($width / $sourceWidth));

            $resized = imagescale($image, $width, $height, IMG_BICUBIC_FIXED);

            if ($resized === false) {
                $this->components->warn("Could not resize to {$width}px");

                continue;
            }

            foreach (['webp' => true, 'avif' => $avifSupported] as $format => $enabled) {
                if (! $enabled) {
                    continue;
                }

                $target = "{$directory}/{$stem}-{$width}.{$format}";

                if (is_file($target) && ! $this->option('force')) {
                    continue;
                }

                $format === 'webp'
                    ? imagewebp($resized, $target, $quality)
                    : @imageavif($resized, $target, $quality);

                if (is_file($target)) {
                    $this->components->twoColumnDetail(
                        basename($target)." ({$width}×{$height})",
                        $this->size(filesize($target))
                    );
                }
            }

            imagedestroy($resized);
        }

        imagedestroy($image);

        if (! $avifSupported) {
            $this->components->warn('GD reports no AVIF support here; only WebP variants were written.');
        }

        return self::SUCCESS;
    }

    private function size(int|false $bytes): string
    {
        return $bytes === false ? '?' : number_format($bytes / 1024, 1).' KB';
    }
}
