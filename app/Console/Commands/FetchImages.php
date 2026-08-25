<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Activities\Models\Activity;
use App\Domain\Blog\Models\Post;
use App\Domain\Catalog\Models\Location;
use App\Domain\Dining\Models\Restaurant;
use App\Domain\Events\Models\Event;
use App\Domain\Lodging\Models\Accommodation;
use App\Domain\Places\Models\Place;
use App\Domain\Tours\Models\Tour;
use App\Services\ImageFetcher;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;

/**
 * Replaces generated placeholder art with openly-licensed photography.
 *
 * Idempotent: anything already showing a real photograph is skipped unless --force is
 * given, so this can be re-run safely as content is added.
 */
class FetchImages extends Command
{
    protected $signature = 'images:fetch
        {--type= : Restrict to one type (places, activities, tours, restaurants, accommodations, events, posts, locations)}
        {--limit=0 : Stop after this many downloads}
        {--force : Re-fetch even where a photograph already exists}
        {--delay=2 : Seconds to wait between items; raise this if you hit HTTP 429}';

    protected $description = 'Download openly-licensed photography and record its attribution';

    private const TYPES = [
        'places' => Place::class,
        'activities' => Activity::class,
        'tours' => Tour::class,
        'restaurants' => Restaurant::class,
        'accommodations' => Accommodation::class,
        'events' => Event::class,
        'posts' => Post::class,
        'locations' => Location::class,
    ];

    public function handle(ImageFetcher $fetcher): int
    {
        $type = $this->option('type');

        if ($type !== null && ! isset(self::TYPES[$type])) {
            $this->error("Unknown type [{$type}]. Expected one of: ".implode(', ', array_keys(self::TYPES)));

            return self::FAILURE;
        }

        $classes = $type !== null ? [$type => self::TYPES[$type]] : self::TYPES;
        $limit = (int) $this->option('limit');
        $downloaded = 0;
        $skipped = 0;
        $attempts = 0;
        // Wikimedia throttles per IP and does not publish the limit, so the pace is
        // tunable rather than hard-coded — a shared or previously-throttled IP needs more.
        $intervalUs = (int) (max(0.0, (float) $this->option('delay')) * 1_000_000);

        foreach ($classes as $label => $class) {
            $this->components->info("Fetching {$label}…");

            foreach ($class::query()->get() as $model) {
                if ($limit > 0 && $downloaded >= $limit) {
                    break 2;
                }

                if (! $this->option('force') && $this->alreadyHasPhoto($model)) {
                    $skipped++;

                    continue;
                }

                // Paced before every attempt, not only after a success: Wikimedia returns
                // 429 for bursts, and a run of failures would otherwise loop at full speed
                // and dig the throttle deeper.
                if ($attempts++ > 0) {
                    usleep($intervalUs);
                }

                $path = $fetcher->fetch($this->queryFor($model), $model->slug);

                if ($path === null) {
                    // Falls back to whatever is already there — usually the generated
                    // placeholder — so a failed lookup never leaves a broken image.
                    // A transport failure is reported differently from "nothing suitable
                    // found", because the two need different responses from the operator.
                    $error = $fetcher->lastError();

                    $this->components->warn($error !== null
                        ? "  request failed for {$model->slug}: {$error}"
                        : "  no openly-licensed image found for {$model->slug}");

                    continue;
                }

                $model->forceFill(['featured_image' => $path])->saveQuietly();
                $downloaded++;

                $this->components->twoColumnDetail($model->slug, $path);

            }
        }

        $this->newLine();
        $this->components->info("Downloaded {$downloaded}, skipped {$skipped}.");
        $this->comment('Attribution recorded in image_credits and rendered where the licence requires it.');

        return self::SUCCESS;
    }

    /** Generated placeholders live under images/seed, real photographs under images/photos. */
    private function alreadyHasPhoto(Model $model): bool
    {
        return str_starts_with((string) $model->featured_image, 'images/photos/');
    }

    /**
     * Builds a search phrase specific enough to return the right subject.
     *
     * "Bahia Palace" alone matches palaces worldwide, so the city is appended for
     * everything except the destinations that are not in Marrakech.
     */
    private function queryFor(Model $model): string
    {
        $title = method_exists($model, 'translatedTitle')
            ? $model->translatedTitle('en')
            : (string) $model->getTranslation('name', 'en', true);

        $isOutsideCity = $model instanceof Location && $model->type === 'destination';

        return $isOutsideCity ? "{$title} Morocco" : "{$title} Marrakech";
    }
}
