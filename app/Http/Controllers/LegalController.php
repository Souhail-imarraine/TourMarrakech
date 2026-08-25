<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\BuildsPageMetadata;
use Illuminate\Contracts\View\View;

/**
 * Privacy policy and terms (master prompt §31).
 *
 * The site collects newsletter subscriptions, enquiry details and account data, which
 * makes a privacy notice a legal requirement rather than a nice-to-have. Both pages
 * describe what this codebase actually does — they are not generic boilerplate, and they
 * need updating whenever the data flows change.
 */
class LegalController extends Controller
{
    use BuildsPageMetadata;

    public function privacy(): View
    {
        return $this->render(
            'pages.legal.privacy',
            'Privacy policy',
            'What personal data this site collects, why, how long it is kept, and how to have it erased.',
            route('privacy'),
        );
    }

    public function terms(): View
    {
        return $this->render(
            'pages.legal.terms',
            'Terms of use',
            'The terms on which this guide to Marrakech is published and may be used.',
            route('terms'),
        );
    }

    private function render(string $view, string $title, string $description, string $url): View
    {
        $trail = $this->trail([$title, null]);

        return view($view, [
            'seo' => $this->seo()->forPage($title, $description, $url),
            'schema' => $this->pageSchema($trail),
            'breadcrumbs' => $trail,
            'title' => $title,
            // Dated so a visitor can see whether the policy changed since they last read it.
            'lastUpdated' => config('marrakech.legal.last_updated'),
        ]);
    }
}
