<x-layouts.app :seo="$seo" :schema="$schema">
    <div class="container-page py-10">
        <x-ui.breadcrumbs :trail="$breadcrumbs" class="mb-5" />

        <header class="max-w-3xl">
            <h1 class="text-3xl font-bold sm:text-4xl">{{ $heading }}</h1>
            <p class="mt-3 text-base leading-7 text-ink-600">
                Practical, first-hand guides to visiting Marrakech — written to answer the questions
                people actually ask before they go.
            </p>
        </header>

        @if ($categories->isNotEmpty())
            <ul class="mt-6 flex flex-wrap gap-2">
                <li>
                    <a href="{{ route('blog.index') }}"
                       @class([
                           'inline-flex rounded-full border px-3.5 py-1.5 text-xs font-medium transition',
                           'border-brand-500 bg-brand-500 text-white' => empty($activeCategory),
                           'border-ink-200 text-ink-600 hover:border-brand-300 hover:text-brand-700' => ! empty($activeCategory),
                       ])>All</a>
                </li>
                @foreach ($categories as $category)
                    <li>
                        <a href="{{ $category->url() }}"
                           @class([
                               'inline-flex rounded-full border px-3.5 py-1.5 text-xs font-medium transition',
                               'border-brand-500 bg-brand-500 text-white' => ($activeCategory ?? null)?->is($category),
                               'border-ink-200 text-ink-600 hover:border-brand-300 hover:text-brand-700' => ! (($activeCategory ?? null)?->is($category)),
                           ])>
                            {{ $category->getTranslation('name', app()->getLocale(), true) }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($posts->isEmpty())
            <p class="mt-10 rounded-xl border border-dashed border-ink-200 p-8 text-center text-sm text-ink-500">
                No articles published yet.
            </p>
        @else
            <ul class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($posts as $post)
                    <li><x-ui.post-card :post="$post" /></li>
                @endforeach
            </ul>

            <div class="mt-10">{{ $posts->onEachSide(1)->links() }}</div>
        @endif
    </div>
</x-layouts.app>
