<x-layouts.app :seo="$seo" :schema="$schema">
    @php
        $locale = app()->getLocale();
        $body = $post->renderedBody($locale);
        $excerpt = $post->getTranslation('excerpt', $locale, true);
    @endphp

    <article class="container-page py-8">
        <x-ui.breadcrumbs :trail="$breadcrumbs" class="mb-5" />

        <header class="mx-auto max-w-3xl">
            @if ($post->category)
                <a href="{{ $post->category->url() }}" class="badge bg-brand-50 text-brand-700">
                    {{ $post->category->getTranslation('name', $locale, true) }}
                </a>
            @endif

            <h1 class="mt-3 text-3xl font-bold leading-tight sm:text-[2.6rem]">{{ $post->translatedTitle() }}</h1>

            @if (is_string($excerpt) && $excerpt !== '')
                <p class="mt-4 text-lg leading-8 text-ink-600">{{ $excerpt }}</p>
            @endif

            <div class="mt-5 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-ink-500">
                @if ($post->author)
                    <span class="font-medium text-ink-700">{{ $post->author->name }}</span>
                    @if ($post->author->role)
                        <span class="text-ink-400">{{ $post->author->role }}</span>
                    @endif
                    <span aria-hidden="true">&middot;</span>
                @endif

                <time datetime="{{ $post->published_at?->toDateString() }}">
                    {{ $post->published_at?->format('j F Y') }}
                </time>
                <span aria-hidden="true">&middot;</span>
                <span>{{ $post->reading_minutes }} min read</span>

                {{-- A visible "last updated" is the single clearest freshness signal for
                     both readers and search engines (§27). --}}
                @if ($post->content_updated_at && $post->content_updated_at->gt($post->published_at))
                    <span aria-hidden="true">&middot;</span>
                    <span class="text-ink-600">Updated {{ $post->content_updated_at->format('j F Y') }}</span>
                @endif
            </div>
        </header>

        @if ($post->featuredImageUrl('large'))
            <figure class="mx-auto mt-8 max-w-4xl overflow-hidden rounded-2xl bg-sand-200">
                <img src="{{ $post->featuredImageUrl('large') }}" alt="{{ $post->featured_image_alt ?? '' }}"
                     fetchpriority="high" decoding="async" class="aspect-[16/9] w-full object-cover">
            </figure>
        @endif

        <div class="mx-auto mt-10 grid max-w-6xl gap-10 lg:grid-cols-[minmax(0,1fr)_260px]">
            <div class="min-w-0">
                @if ($body)
                    <div class="prose-article mx-auto max-w-3xl">{!! $body !!}</div>
                @endif

                @if ($post->faqs->isNotEmpty())
                    <section class="mx-auto mt-12 max-w-3xl" aria-labelledby="faq-heading">
                        <h2 id="faq-heading" class="text-2xl font-bold">Frequently asked questions</h2>
                        <dl class="mt-5 divide-y divide-ink-100 border-y border-ink-100">
                            @foreach ($post->faqs as $faq)
                                <div class="py-4">
                                    <dt class="text-sm font-semibold text-ink-900">{{ $faq->getTranslation('question', $locale, true) }}</dt>
                                    <dd class="mt-2 text-sm leading-7 text-ink-600">{{ $faq->getTranslation('answer', $locale, true) }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endif

                <div class="mx-auto max-w-3xl">
                    <x-ui.trust-note :item="$post" />
                </div>

                <x-ui.author-bio :author="$post->author" />

                @if ($post->pillar)
                    <p class="mx-auto mt-8 max-w-3xl rounded-xl bg-sand-100 p-4 text-sm text-ink-700">
                        This article is part of our
                        <a href="{{ $post->pillar->url() }}" class="font-semibold text-brand-700 underline">
                            {{ $post->pillar->translatedTitle() }}</a>.
                    </p>
                @endif
            </div>

            {{-- Table of contents, generated from the article's own headings (§26). --}}
            @if (count($toc) > 1)
                <aside class="order-first lg:order-none lg:sticky lg:top-28 lg:self-start">
                    <nav aria-labelledby="toc-heading" class="rounded-xl border border-ink-100 p-5">
                        <h2 id="toc-heading" class="text-xs font-semibold uppercase tracking-wide text-ink-400">
                            On this page
                        </h2>
                        <ul class="mt-3 space-y-2 text-sm">
                            @foreach ($toc as $entry)
                                <li @class(['pl-3' => $entry['level'] === 3])>
                                    <a href="#{{ $entry['id'] }}" class="text-ink-600 hover:text-brand-700">
                                        {{ $entry['text'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                </aside>
            @endif
        </div>

        @if ($related->isNotEmpty())
            <section class="mt-16" aria-labelledby="related-heading">
                <h2 id="related-heading" class="mb-6 text-2xl font-bold">Keep reading</h2>
                <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($related as $relatedItem)
                        <li>
                            @if ($relatedItem instanceof \App\Domain\Blog\Models\Post)
                                <x-ui.post-card :post="$relatedItem" />
                            @else
                                <x-ui.card :item="$relatedItem" class="h-full" />
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </article>
</x-layouts.app>
