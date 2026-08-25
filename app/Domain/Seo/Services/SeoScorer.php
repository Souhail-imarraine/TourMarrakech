<?php

declare(strict_types=1);

namespace App\Domain\Seo\Services;

use App\Domain\Shared\Models\ContentModel;
use Illuminate\Support\Str;

/**
 * A local readability and completeness score for one page (master prompt §25).
 *
 * This is emphatically **not** a prediction of Google rankings, and the admin says so.
 * It checks a fixed list of things that are objectively either present or absent — title
 * length, description length, headings, alt text, internal links, word count — so an
 * editor can see at a glance what is missing before publishing. Nothing here is guesswork
 * about an algorithm; every check is a fact about the page.
 */
class SeoScorer
{
    /** @return array{score: int, checks: list<array{label: string, passed: bool, hint: string}>} */
    public function score(ContentModel $model): array
    {
        $resolver = app(SeoResolver::class);
        $seo = $resolver->forModel($model);

        $body = $this->bodyText($model);
        $words = Str::wordCount(strip_tags($body));
        $title = $seo->title;
        $description = $seo->description;

        $checks = [
            $this->check(
                'Title length',
                mb_strlen($title) >= 25 && mb_strlen($title) <= (int) config('marrakech.seo.title_max'),
                'Aim for 25–60 characters so it is not truncated in results.'
            ),
            $this->check(
                'Description length',
                mb_strlen($description) >= (int) config('marrakech.seo.description_min')
                    && mb_strlen($description) <= (int) config('marrakech.seo.description_max'),
                'Aim for 70–160 characters.'
            ),
            $this->check(
                'Focus keyword in title',
                $this->keywordInTitle($model, $title),
                'Set a focus keyword in the SEO panel and use it in the title.'
            ),
            $this->check(
                'Readable slug',
                $this->slugIsReadable($model->slug),
                'Use a short, word-based slug with no dates or ids.'
            ),
            $this->check(
                'Enough content',
                $words >= 300,
                "Currently {$words} words. Thin pages rarely earn a position; aim for 300+."
            ),
            $this->check(
                'Has subheadings',
                preg_match('/<h[23][^>]*>/i', $body) === 1,
                'Break the text with h2/h3 headings — they also build the table of contents.'
            ),
            $this->check(
                'Featured image set',
                filled($model->featured_image) || $model->getFirstMedia('featured') !== null,
                'Pages without an image look broken when shared.'
            ),
            $this->check(
                'Images have alt text',
                $this->imagesHaveAlt($body),
                'Every <img> in the body needs alt text, for screen readers and image search.'
            ),
            $this->check(
                'Internal links',
                substr_count(strtolower($body), 'href="'.strtolower(config('app.url'))) >= 1
                    || preg_match('/href="\//i', $body) === 1,
                'Link to at least one other page on the site (§13).'
            ),
            $this->check(
                'Indexable',
                $model->seo?->allow_indexing ?? true,
                'This page is set to noindex, so it will not appear in search at all.'
            ),
            $this->check(
                'Verification recorded',
                $model->verified_at !== null,
                'Set "details last verified" so readers know how current this is (§27).'
            ),
        ];

        $passed = count(array_filter($checks, static fn (array $c): bool => $c['passed']));

        return [
            'score' => (int) round($passed / count($checks) * 100),
            'checks' => $checks,
        ];
    }

    /** @return array{label: string, passed: bool, hint: string} */
    private function check(string $label, bool $passed, string $hint): array
    {
        return ['label' => $label, 'passed' => $passed, 'hint' => $hint];
    }

    private function bodyText(ContentModel $model): string
    {
        foreach (['body', 'description'] as $attribute) {
            $value = $model->getAttribute($attribute);

            if (is_string($value) && trim($value) !== '') {
                return $value;
            }
        }

        return '';
    }

    private function keywordInTitle(ContentModel $model, string $title): bool
    {
        $keyword = $model->seo?->focus_keyword;

        if (blank($keyword)) {
            return false;
        }

        return Str::contains(Str::lower($title), Str::lower($keyword));
    }

    /** Rejects slugs that are mostly digits or carry a date, which age badly. */
    private function slugIsReadable(string $slug): bool
    {
        return strlen($slug) <= 72
            && preg_match('/\d{4}[-_]\d{2}/', $slug) !== 1
            && preg_match('/^[a-z0-9-]+$/', $slug) === 1;
    }

    private function imagesHaveAlt(string $body): bool
    {
        preg_match_all('/<img\b[^>]*>/i', $body, $images);

        if ($images[0] === []) {
            // No images is not a failure — an article without pictures can still be good.
            return true;
        }

        foreach ($images[0] as $img) {
            if (preg_match('/\balt\s*=\s*"[^"]+"/i', $img) !== 1) {
                return false;
            }
        }

        return true;
    }
}
