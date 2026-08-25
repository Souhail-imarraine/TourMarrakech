<x-layouts.app :seo="$seo" :schema="$schema">
    @php
        $locale = app()->getLocale();
        $name = $location->getTranslation('name', $locale, true);
        $description = $location->getTranslation('description', $locale, true);
        $summary = $location->getTranslation('short_description', $locale, true);
    @endphp

    <div class="container-page py-10">
        <x-ui.breadcrumbs :trail="$breadcrumbs" class="mb-5" />

        <header class="max-w-3xl">
            <span class="badge bg-brand-50 text-brand-700">
                {{ \Illuminate\Support\Str::headline($location->type) }}
            </span>
            <h1 class="mt-3 text-3xl font-bold sm:text-4xl">{{ $name }}</h1>
            @if ($summary)
                <p class="mt-3 text-lg leading-8 text-ink-600">{{ $summary }}</p>
            @endif
        </header>

        @if ($description)
            <div class="prose-article mt-8 max-w-3xl">{!! $description !!}</div>
        @endif

        @foreach ([
            ['title' => "Things to do in {$name}", 'items' => $activities],
            ['title' => "Places to visit in {$name}", 'items' => $places],
            ['title' => "Where to eat in {$name}", 'items' => $restaurants],
            ['title' => "Where to stay in {$name}", 'items' => $stays],
        ] as $section)
            @if ($section['items']->isNotEmpty())
                <section class="mt-12">
                    <h2 class="mb-6 text-2xl font-bold">{{ $section['title'] }}</h2>
                    <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($section['items'] as $item)
                            <li><x-ui.card :item="$item" class="h-full" /></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @endforeach
    </div>
</x-layouts.app>
