@props(['trail' => []])

@if (count($trail) > 1)
    {{-- Visible breadcrumbs; the matching BreadcrumbList JSON-LD is emitted separately
         by the page's schema graph. --}}
    <nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => 'text-xs text-ink-500']) }}>
        <ol class="flex flex-wrap items-center gap-1.5">
            @foreach ($trail as $index => $crumb)
                <li class="flex items-center gap-1.5">
                    @if ($crumb['url'] && ! $loop->last)
                        <a href="{{ $crumb['url'] }}" class="hover:text-brand-700">{{ $crumb['name'] }}</a>
                    @else
                        <span @if ($loop->last) aria-current="page" class="text-ink-700" @endif>
                            {{ \Illuminate\Support\Str::limit($crumb['name'], 60) }}
                        </span>
                    @endif

                    @unless ($loop->last)
                        <span aria-hidden="true" class="text-ink-300">/</span>
                    @endunless
                </li>
            @endforeach
        </ol>
    </nav>
@endif
