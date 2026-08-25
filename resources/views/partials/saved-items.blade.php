@if ($items->isEmpty())
    <p class="rounded-xl border border-dashed border-ink-200 p-10 text-center text-sm text-ink-500">
        Nothing saved yet. Tap the heart on anything you like and it will appear here.
    </p>
@else
    <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @foreach ($items as $item)
            <li>
                @if ($item instanceof \App\Domain\Blog\Models\Post)
                    <x-ui.post-card :post="$item" />
                @else
                    <x-ui.card :item="$item" class="h-full" />
                @endif
            </li>
        @endforeach
    </ul>
@endif
