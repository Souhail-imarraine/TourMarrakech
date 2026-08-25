<?php

declare(strict_types=1);

namespace App\Domain\Seo\Data;

/**
 * The finished head for one page.
 *
 * Every field is already resolved by the time this exists, so the Blade layer only
 * prints values and never has to decide fallbacks.
 */
final readonly class SeoData
{
    public function __construct(
        public string $title,
        public string $description,
        public string $canonical,
        public string $robots = 'index, follow',
        public ?string $ogTitle = null,
        public ?string $ogDescription = null,
        public ?string $ogImage = null,
        public string $ogType = 'website',
        public ?string $twitterTitle = null,
        public ?string $twitterDescription = null,
        public ?string $twitterImage = null,
        public ?string $publishedTime = null,
        public ?string $modifiedTime = null,
        /** @var list<array{locale: string, url: string}> */
        public array $alternates = [],
    ) {}

    public function ogTitle(): string
    {
        return $this->ogTitle ?? $this->title;
    }

    public function ogDescription(): string
    {
        return $this->ogDescription ?? $this->description;
    }

    public function twitterTitle(): string
    {
        return $this->twitterTitle ?? $this->ogTitle();
    }

    public function twitterDescription(): string
    {
        return $this->twitterDescription ?? $this->ogDescription();
    }

    public function twitterImage(): ?string
    {
        return $this->twitterImage ?? $this->ogImage;
    }

    /** Summary cards without an image look broken, so the card type follows the image. */
    public function twitterCard(): string
    {
        return $this->twitterImage() !== null ? 'summary_large_image' : 'summary';
    }
}
