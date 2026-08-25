@php
    $seo = app(\App\Domain\Seo\Services\SeoResolver::class)
        ->forPage('Page removed', 'This page has been permanently removed.');
@endphp

<x-layouts.app :seo="$seo" :noindex="true">
    <div class="container-page py-24 text-center">
        <p class="font-display text-6xl font-bold text-brand-500">410</p>
        <h1 class="mt-4 text-3xl font-bold">This page has been removed</h1>
        <p class="mx-auto mt-3 max-w-md text-ink-600">
            We took this one down deliberately rather than leaving outdated information up.
        </p>

        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ route('home') }}" class="btn-primary">Back to home</a>
            <a href="{{ route('blog.index') }}" class="btn-secondary">Read the blog</a>
        </div>
    </div>
</x-layouts.app>
