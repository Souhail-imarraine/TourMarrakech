@php
    // Error views are rendered outside the normal controller flow, so they build their
    // own metadata rather than receiving it.
    $seo = app(\App\Domain\Seo\Services\SeoResolver::class)
        ->forPage('Page not found', 'The page you were looking for does not exist.');
@endphp

<x-layouts.app :seo="$seo" :noindex="true">
    <div class="container-page py-24 text-center">
        <p class="font-display text-6xl font-bold text-brand-500">404</p>
        <h1 class="mt-4 text-3xl font-bold">We can't find that page</h1>
        <p class="mx-auto mt-3 max-w-md text-ink-600">
            It may have moved, or the link may be out of date. These are good places to pick things up again.
        </p>

        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ route('home') }}" class="btn-primary">Back to home</a>
            <a href="{{ route('activities.index') }}" class="btn-secondary">Things to do</a>
            <a href="{{ route('guide.index') }}" class="btn-secondary">Travel guide</a>
        </div>
    </div>
</x-layouts.app>
