@props(['name' => 'all', 'class' => 'h-6 w-6'])

{{--
    Inline SVGs rather than an icon font or sprite sheet: the category strip is above the
    fold, and an external icon request there costs a round trip and risks a layout shift
    on the largest visual element of the homepage.

    `name` maps to Category::$icon, populated by CategorySeeder.
--}}
@php
    $paths = [
        // Adventure — mountain peaks
        'adventure' => '<path d="M3 19h18L14.5 7l-3.2 5.6-2.1-3L3 19Z" stroke-linejoin="round"/>
                        <circle cx="17.5" cy="5.5" r="1.8"/>',

        // Cultural — arched monument
        'cultural' => '<path d="M5 20V11a7 7 0 0 1 14 0v9" stroke-linejoin="round"/>
                       <path d="M10 20v-5a2 2 0 0 1 4 0v5" stroke-linejoin="round"/>
                       <path d="M3 20h18" stroke-linecap="round"/>',

        // Food & Drink — tagine
        'food' => '<path d="M4 17h16" stroke-linecap="round"/>
                   <path d="M5.5 17a6.5 6.5 0 0 1 13 0" stroke-linejoin="round"/>
                   <path d="M12 4v2.5" stroke-linecap="round"/>
                   <circle cx="12" cy="3.2" r="1"/>',

        // Day Trips — road to the horizon
        'day-trips' => '<path d="M4 20 9 5h6l5 15" stroke-linejoin="round"/>
                        <path d="M12 8v1.5M12 12v1.5M12 16v1.5" stroke-linecap="round"/>',

        // Wellness — lotus / steam
        'wellness' => '<path d="M12 20c-4 0-7-2.5-7-6 2.5 0 4.5 1 6 2.6C12.7 14 14.8 13 17 13c1.4 0 2.7.3 3.9.9-.8 3.6-4.2 6.1-8.9 6.1Z" stroke-linejoin="round"/>
                       <path d="M12 16c-1.6-2-2.4-4-2.4-6C9.6 7.7 10.5 5.6 12 4c1.5 1.6 2.4 3.7 2.4 6 0 2-.8 4-2.4 6Z" stroke-linejoin="round"/>',

        // Shopping — basket
        'shopping' => '<path d="M4 8h16l-1.4 11.2a1.5 1.5 0 0 1-1.5 1.3H6.9a1.5 1.5 0 0 1-1.5-1.3L4 8Z" stroke-linejoin="round"/>
                       <path d="M8.5 8V6a3.5 3.5 0 0 1 7 0v2" stroke-linecap="round"/>',

        // Nightlife — crescent moon
        'nightlife' => '<path d="M20 14.5A8 8 0 0 1 9.5 4a8.2 8.2 0 1 0 10.5 10.5Z" stroke-linejoin="round"/>
                        <path d="M16 4.5l.6 1.5 1.5.6-1.5.6-.6 1.5-.6-1.5L13.9 6.6l1.5-.6L16 4.5Z" stroke-linejoin="round"/>',

        // Family — two figures
        'family' => '<circle cx="8.5" cy="7" r="2.4"/>
                     <circle cx="16" cy="9" r="1.9"/>
                     <path d="M4 20v-2.2a4.5 4.5 0 0 1 9 0V20" stroke-linecap="round" stroke-linejoin="round"/>
                     <path d="M14.5 20v-1.6a3.6 3.6 0 0 1 5.5-3" stroke-linecap="round" stroke-linejoin="round"/>',

        // Free — price tag
        'free' => '<path d="M4 12.6V5.5A1.5 1.5 0 0 1 5.5 4h7.1a2 2 0 0 1 1.4.6l6 6a2 2 0 0 1 0 2.8l-6.6 6.6a2 2 0 0 1-2.8 0l-6-6a2 2 0 0 1-.6-1.4Z" stroke-linejoin="round"/>
                 <circle cx="8.6" cy="8.6" r="1.4"/>',

        // All categories — grid
        'all' => '<rect x="4" y="4" width="6.5" height="6.5" rx="1.4"/>
                  <rect x="13.5" y="4" width="6.5" height="6.5" rx="1.4"/>
                  <rect x="4" y="13.5" width="6.5" height="6.5" rx="1.4"/>
                  <rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.4"/>',
    ];

    $path = $paths[$name] ?? $paths['all'];
@endphp

<svg class="{{ $class }}" viewBox="0 0 24 24" fill="none" stroke="currentColor"
     stroke-width="1.6" aria-hidden="true">
    {!! $path !!}
</svg>
