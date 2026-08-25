@props(['title', 'subtitle' => null])

<div class="container-page py-14">
    <div class="mx-auto max-w-md">
        <x-ui.breadcrumbs :trail="$breadcrumbs ?? []" class="mb-5" />

        <div class="rounded-2xl border border-ink-100 bg-white p-7 shadow-card">
            <h1 class="text-2xl font-bold">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-2 text-sm leading-6 text-ink-600">{{ $subtitle }}</p>
            @endif

            @if (session('auth_status'))
                <p class="mt-4 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800">
                    {{ session('auth_status') }}
                </p>
            @endif

            {{ $slot }}
        </div>

        {{ $footer ?? '' }}
    </div>
</div>
