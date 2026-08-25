@props(['facts' => [], 'title' => 'Practical information'])

@php
    $facts = array_filter($facts, static fn ($value) => $value !== null && $value !== '' && $value !== []);
@endphp

@if ($facts !== [])
    <div class="rounded-xl border border-ink-100 bg-white p-5 shadow-card">
        <h2 class="text-sm font-semibold text-ink-900">{{ $title }}</h2>
        <dl class="mt-4 space-y-3 text-sm">
            @foreach ($facts as $label => $value)
                <div class="flex items-start justify-between gap-4">
                    <dt class="shrink-0 text-ink-500">{{ $label }}</dt>
                    <dd class="text-right font-medium text-ink-900">{!! $value !!}</dd>
                </div>
            @endforeach
        </dl>

        {{ $slot }}
    </div>
@endif
