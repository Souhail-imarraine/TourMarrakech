<x-layouts.app :seo="$seo" :schema="$schema">
    <div class="container-page py-10">
        <x-ui.breadcrumbs :trail="$breadcrumbs" class="mb-5" />

        <header class="max-w-3xl">
            <h1 class="text-3xl font-bold sm:text-4xl">Marrakech Travel Guide</h1>
            <p class="mt-3 text-base leading-7 text-ink-600">
                Everything worth knowing before you go, organised into topics. Each guide below links
                to the detailed articles underneath it.
            </p>
        </header>

        @if ($pillars->isEmpty())
            <p class="mt-10 rounded-xl border border-dashed border-ink-200 p-8 text-center text-sm text-ink-500">
                Guides are being written.
            </p>
        @else
            {{-- Pillar-and-cluster structure (§41): each pillar renders with its supporting
                 articles, which is both the reader's path through the topic and the internal
                 link graph search engines follow. --}}
            <div class="mt-10 space-y-12">
                @foreach ($pillars as $pillar)
                    <section class="grid gap-6 rounded-2xl border border-ink-100 p-6 lg:grid-cols-[300px_minmax(0,1fr)]">
                        <div>
                            <a href="{{ $pillar->url() }}" class="group block">
                                <div class="aspect-[16/10] overflow-hidden rounded-xl bg-sand-200">
                                    @if ($pillar->featuredImageUrl('medium'))
                                        <img src="{{ $pillar->featuredImageUrl('medium') }}" alt="" loading="lazy" decoding="async"
                                             class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                                    @endif
                                </div>
                                <h2 class="mt-4 text-xl font-bold group-hover:text-brand-700">
                                    {{ $pillar->translatedTitle() }}
                                </h2>
                            </a>
                            @php $excerpt = $pillar->getTranslation('excerpt', app()->getLocale(), true); @endphp
                            @if (is_string($excerpt) && $excerpt !== '')
                                <p class="mt-2 text-sm leading-6 text-ink-600">{{ $excerpt }}</p>
                            @endif
                        </div>

                        <div>
                            @if ($pillar->supportingPosts->isNotEmpty())
                                <h3 class="text-xs font-semibold uppercase tracking-wide text-ink-400">In this guide</h3>
                                <ul class="mt-3 divide-y divide-ink-100">
                                    @foreach ($pillar->supportingPosts as $supporting)
                                        <li>
                                            <a href="{{ $supporting->url() }}"
                                               class="flex items-center justify-between gap-4 py-3 text-sm hover:text-brand-700">
                                                <span class="font-medium">{{ $supporting->translatedTitle() }}</span>
                                                <span class="shrink-0 text-xs text-ink-400">{{ $supporting->reading_minutes }} min</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            <a href="{{ $pillar->url() }}" class="btn-secondary mt-5 inline-flex">Read the full guide</a>
                        </div>
                    </section>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.app>
