@props([
    'items',
    'heading',
    'intro' => null,
    'breadcrumbs' => [],
    'emptyMessage' => 'Nothing published here yet.',
])

<div class="container-page py-10">
    <x-ui.breadcrumbs :trail="$breadcrumbs" class="mb-5" />

    <header class="max-w-3xl">
        <h1 class="text-3xl font-bold sm:text-4xl">{{ $heading }}</h1>
        @if ($intro)
            <p class="mt-3 text-base leading-7 text-ink-600">{{ $intro }}</p>
        @endif
    </header>

    {{-- Filters supplied by the page, if any. --}}
    {{ $filters ?? '' }}

    @if ($items->isEmpty())
        <p class="mt-10 rounded-xl border border-dashed border-ink-200 p-8 text-center text-sm text-ink-500">
            {{ $emptyMessage }}
        </p>
    @else
        <ul class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($items as $item)
                <li><x-ui.card :item="$item" class="h-full" /></li>
            @endforeach
        </ul>

        @if ($items instanceof \Illuminate\Contracts\Pagination\Paginator || $items instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
            <div class="mt-10">
                {{ $items->onEachSide(1)->links() }}
            </div>
        @endif
    @endif
</div>
