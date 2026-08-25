<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Blog\Models\Post;
use App\Domain\Blog\Models\PostCategory;
use App\Http\Controllers\Concerns\BuildsPageMetadata;
use App\Services\RelatedContentService;
use Illuminate\Contracts\View\View;

class BlogController extends Controller
{
    use BuildsPageMetadata;

    public function index(): View
    {
        $posts = Post::query()
            ->published()
            ->with(['category', 'author'])
            ->latest('published_at')
            ->paginate(9);

        $trail = $this->trail(['Blog', null]);

        return view('pages.blog.index', [
            'posts' => $posts,
            'categories' => PostCategory::query()->active()->orderBy('position')->get(),
            'heading' => 'Marrakech Travel Blog',
            'seo' => $this->seo()->forPage(
                'Marrakech Travel Blog: Guides, Tips & Itineraries',
                'Practical guides to visiting Marrakech: itineraries, neighbourhoods, food, '
                    .'transport and the things worth knowing before you go.',
                route('blog.index'),
            ),
            'schema' => $this->listingSchema($trail, $posts->getCollection(), 'Marrakech travel blog'),
            'breadcrumbs' => $trail,
        ]);
    }

    /**
     * The travel-guide hub: the pillar pages of master prompt §41, each linking down to
     * its supporting cluster.
     */
    public function guide(): View
    {
        $pillars = Post::query()
            ->published()
            ->pillars()
            ->with(['category', 'author', 'supportingPosts' => fn ($q) => $q->published()->limit(6)])
            ->get();

        $trail = $this->trail(['Travel guide', null]);

        return view('pages.blog.guide', [
            'pillars' => $pillars,
            'seo' => $this->seo()->forPage(
                'Marrakech Travel Guide: Everything You Need to Know',
                'A complete Marrakech travel guide: when to go, how many days you need, where to stay, '
                    .'how to get around, what to eat and how to stay safe.',
                route('guide.index'),
            ),
            'schema' => $this->listingSchema($trail, $pillars, 'Marrakech travel guide'),
            'breadcrumbs' => $trail,
        ]);
    }

    public function category(PostCategory $category): View
    {
        abort_unless($category->is_active, 404);

        $posts = Post::query()
            ->published()
            ->where('post_category_id', $category->getKey())
            ->with(['category', 'author'])
            ->latest('published_at')
            ->paginate(9);

        $name = $category->getTranslation('name', app()->getLocale(), true);
        $trail = $this->trail(['Blog', route('blog.index')], [$name, null]);

        return view('pages.blog.index', [
            'posts' => $posts,
            'categories' => PostCategory::query()->active()->orderBy('position')->get(),
            'activeCategory' => $category,
            'heading' => $name,
            'seo' => $this->seo()->forModel($category, [
                'title' => "{$name} — Marrakech Travel Blog",
                'description' => $category->getTranslation('description', app()->getLocale(), true),
            ]),
            'schema' => $this->listingSchema($trail, $posts->getCollection(), $name),
            'breadcrumbs' => $trail,
        ]);
    }

    public function show(PostCategory $category, Post $post, RelatedContentService $related): View
    {
        abort_unless($post->isPublished(), 404);
        // The category segment is part of the canonical URL, so a mismatched one is a
        // different (wrong) URL rather than an alias for this article.
        abort_unless($post->post_category_id === $category->getKey(), 404);

        $post->load(['category', 'author', 'faqs', 'seo', 'pillar']);

        $trail = $this->trail(
            ['Blog', route('blog.index')],
            [$category->getTranslation('name', app()->getLocale(), true), $category->url()],
            [$post->translatedTitle(), null],
        );

        return view('pages.blog.show', [
            'post' => $post,
            'related' => $related->for($post),
            'toc' => $post->tableOfContents(),
            'seo' => $this->metaFor($post),
            'schema' => $this->pageSchema($trail, $post),
            'breadcrumbs' => $trail,
        ]);
    }
}
