<?php

declare(strict_types=1);

namespace App\Domain\Seo\Observers;

use App\Domain\Seo\Models\KeywordTarget;

/**
 * Keeps a page's focus keyword in step with its primary target.
 *
 * This is what makes the table more than a spreadsheet: marking a keyword primary writes
 * it into the page's SeoMetadata, which immediately activates the "focus keyword in
 * title" check in SeoScorer. Research and the page stop being two separate places that
 * quietly disagree.
 *
 * Only one keyword per page can be primary — promoting a second demotes the first, so a
 * page always has exactly one thing it is trying to win.
 */
class KeywordTargetObserver
{
    public function saved(KeywordTarget $target): void
    {
        if (! $target->is_primary || $target->targetable_type === null) {
            return;
        }

        // Captured before demotion: these are the values this automation previously wrote,
        // and are therefore safe to replace.
        $previous = $this->demoteSiblings($target);

        $this->writeFocusKeyword($target, $previous);
    }

    /**
     * Demotes any other primary keyword on the same page.
     *
     * @return list<string> The keywords that were demoted.
     */
    private function demoteSiblings(KeywordTarget $target): array
    {
        $siblings = KeywordTarget::query()
            ->where('targetable_type', $target->targetable_type)
            ->where('targetable_id', $target->targetable_id)
            ->whereKeyNot($target->getKey())
            ->where('is_primary', true)
            ->get();

        if ($siblings->isEmpty()) {
            return [];
        }

        KeywordTarget::query()
            ->whereKey($siblings->modelKeys())
            // Quietly, or each demotion would re-enter this observer.
            ->update(['is_primary' => false]);

        return $siblings->pluck('keyword')->all();
    }

    /**
     * @param  list<string>  $previouslyWritten  Keywords this automation had set before now.
     */
    private function writeFocusKeyword(KeywordTarget $target, array $previouslyWritten): void
    {
        $page = $target->targetable;

        if ($page === null || ! method_exists($page, 'seo')) {
            return;
        }

        $seo = $page->seo()->firstOrNew([]);
        $current = $seo->focus_keyword;

        /*
         * Never clobber a keyword an editor typed into the SEO panel by hand — that is a
         * deliberate override and the automation defers to it.
         *
         * "Typed by hand" means: present, not ours already, and not a value a previously
         * primary keyword put there. Without that last condition, promoting a second
         * keyword would silently do nothing, because the first one's value looks exactly
         * like an editor override.
         */
        $isOurs = $current === $target->keyword || in_array($current, $previouslyWritten, true);

        if (filled($current) && ! $isOurs) {
            return;
        }

        $seo->focus_keyword = $target->keyword;
        $page->seo()->save($seo);
    }
}
