<x-layouts.app :seo="$seo" :schema="$schema">
    <x-content.listing
        :items="$activities"
        :heading="$heading"
        :intro="$intro"
        :breadcrumbs="$breadcrumbs"
        empty-message="No activities have been published yet.">

        <x-slot:filters>
            <div class="mt-6 space-y-3">
                {{-- Audience landing pages (§11). Each is a real page with its own copy,
                     not a query-string variant of this one. --}}
                <ul class="flex flex-wrap gap-2">
                    <li>
                        <a href="{{ route('activities.index') }}"
                           @class([
                               'inline-flex rounded-full border px-3.5 py-1.5 text-xs font-medium transition',
                               'border-brand-500 bg-brand-500 text-white' => empty($activeAudience) && empty($activeCategory),
                               'border-ink-200 text-ink-600 hover:border-brand-300 hover:text-brand-700' => ! empty($activeAudience) || ! empty($activeCategory),
                           ])>
                            All
                        </a>
                    </li>
                    @foreach ($audiences as $key => $label)
                        <li>
                            <a href="{{ route('activities.audience', $key) }}"
                               @class([
                                   'inline-flex rounded-full border px-3.5 py-1.5 text-xs font-medium transition',
                                   'border-brand-500 bg-brand-500 text-white' => ($activeAudience ?? null) === $key,
                                   'border-ink-200 text-ink-600 hover:border-brand-300 hover:text-brand-700' => ($activeAudience ?? null) !== $key,
                               ])>
                                {{ \Illuminate\Support\Str::headline($key) }}
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if ($categories->isNotEmpty())
                    <ul class="flex flex-wrap gap-2">
                        @foreach ($categories as $category)
                            <li>
                                <a href="{{ route('activities.category', $category->slug) }}"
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
            </div>
        </x-slot:filters>
    </x-content.listing>
</x-layouts.app>
