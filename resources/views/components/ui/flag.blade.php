@props(['locale' => 'en', 'class' => 'h-3.5 w-5 shrink-0 rounded-sm'])

{{--
    Simplified inline flags for the language switcher.

    Inline SVG rather than emoji: flag emoji do not render as flags on Windows, which is
    the platform this is developed and largely browsed on, so the emoji approach would
    show bare letter pairs ("GB") to a large share of visitors.
--}}
@php
    $flags = [
        'en' => '<rect width="20" height="14" fill="#012169"/>
                 <path d="M0 0l20 14M20 0L0 14" stroke="#fff" stroke-width="2.8"/>
                 <path d="M0 0l20 14M20 0L0 14" stroke="#C8102E" stroke-width="1.6"/>
                 <path d="M10 0v14M0 7h20" stroke="#fff" stroke-width="4.6"/>
                 <path d="M10 0v14M0 7h20" stroke="#C8102E" stroke-width="2.8"/>',

        'fr' => '<rect width="6.67" height="14" fill="#002395"/>
                 <rect x="6.67" width="6.66" height="14" fill="#fff"/>
                 <rect x="13.33" width="6.67" height="14" fill="#ED2939"/>',

        'ar' => '<rect width="20" height="14" fill="#C1272D"/>
                 <path d="m10 4.4 1.1 3.3h3.4l-2.8 2 1.1 3.3-2.8-2-2.8 2 1.1-3.3-2.8-2h3.4L10 4.4Z"
                       fill="none" stroke="#006233" stroke-width="0.8"/>',

        'es' => '<rect width="20" height="14" fill="#AA151B"/>
                 <rect y="3.5" width="20" height="7" fill="#F1BF00"/>',
    ];

    $flag = $flags[$locale] ?? $flags['en'];
@endphp

<svg class="{{ $class }}" viewBox="0 0 20 14" aria-hidden="true">
    {!! $flag !!}
</svg>
