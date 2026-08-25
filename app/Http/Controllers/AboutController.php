<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Blog\Models\Author;
use App\Http\Controllers\Concerns\BuildsPageMetadata;
use Illuminate\Contracts\View\View;

/**
 * Who is behind the guide (master prompt §31).
 *
 * Google's quality raters are told to look for this page by name, and a travel site that
 * cannot say who writes it has no claim to expertise. It is also the page a partner reads
 * before deciding whether to work with you.
 */
class AboutController extends Controller
{
    use BuildsPageMetadata;

    public function __invoke(): View
    {
        $trail = $this->trail(['About', null]);

        $authors = Author::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('pages.about', [
            'seo' => $this->seo()->forPage(
                'About Marrakech Discovery',
                'Who writes this guide to Marrakech, how we research it, and how to reach us.',
                route('about'),
            ),
            'schema' => $this->pageSchema($trail),
            'breadcrumbs' => $trail,
            'authors' => $authors,
        ]);
    }
}
