<x-layouts.app :seo="$seo" :schema="$schema" :noindex="$noindex">
    <div class="container-page py-10" x-data="savedPage(@js(route('saved.items')))">
        <x-ui.breadcrumbs :trail="$breadcrumbs" class="mb-5" />

        <header class="max-w-3xl">
            <h1 class="text-3xl font-bold sm:text-4xl">Your saved places</h1>
            <p class="mt-3 text-base leading-7 text-ink-600">
                Saved on this device. No account needed — clearing your browser data will clear this list.
            </p>
        </header>

        <div class="mt-8">
            <template x-if="loading">
                <p class="rounded-xl border border-dashed border-ink-200 p-10 text-center text-sm text-ink-500">
                    Loading your list…
                </p>
            </template>

            {{-- Cards arrive as a server-rendered fragment so they are identical to the
                 ones used everywhere else on the site. --}}
            <div x-show="!loading" x-html="html"></div>
        </div>
    </div>
</x-layouts.app>
