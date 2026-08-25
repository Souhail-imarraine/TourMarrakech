@props(['author'])

{{--
    The "who wrote this, and why should I believe them" box.

    Google's quality guidelines ask raters to look for exactly this on advice content, and a
    traveller deciding whether to trust a recommendation asks the same question. Only the
    fields that have been filled in are rendered — a bio box with an empty bio is noise.
--}}
@if ($author && ($author->bio || $author->credentials))
    <aside class="mx-auto mt-12 max-w-3xl rounded-2xl border border-ink-200 bg-sand-50 p-6"
           aria-labelledby="author-bio-heading">
        <div class="flex gap-5">
            @if ($author->avatar)
                <img src="{{ $author->avatar }}" alt="" width="64" height="64" loading="lazy"
                     class="h-16 w-16 flex-none rounded-full object-cover">
            @endif

            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-ink-500">Written by</p>

                <h2 id="author-bio-heading" class="mt-1 font-semibold text-ink-900">
                    {{ $author->name }}@if ($author->role)<span class="font-normal text-ink-500"> — {{ $author->role }}</span>@endif
                </h2>

                @if ($author->bio)
                    <p class="mt-2 text-sm leading-6 text-ink-600">{{ $author->bio }}</p>
                @endif

                @if ($author->credentials)
                    <p class="mt-2 text-sm leading-6 text-ink-500">{{ $author->credentials }}</p>
                @endif

                <p class="mt-3 text-sm">
                    <a href="{{ route('about') }}" class="font-medium text-brand-700 underline">
                        How we research our guides
                    </a>
                </p>
            </div>
        </div>
    </aside>
@endif
