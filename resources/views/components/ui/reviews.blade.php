@props(['item'])

@php
    $reviews = $item->relationLoaded('reviews') ? $item->reviews : $item->reviews()->limit(10)->get();
    $type = $item->contentType();
@endphp

<section id="reviews" class="mt-12" aria-labelledby="reviews-heading">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <h2 id="reviews-heading" class="text-2xl font-bold">Reviews</h2>

        @if ($item->rating)
            <p class="flex items-center gap-1.5 text-sm">
                <span class="flex text-brand-500" aria-hidden="true">
                    @for ($star = 1; $star <= 5; $star++)
                        <svg class="h-4 w-4" viewBox="0 0 20 20"
                             fill="{{ $star <= round((float) $item->rating) ? 'currentColor' : 'none' }}"
                             stroke="currentColor" stroke-width="1.5">
                            <path d="m10 2 2.4 5 5.6.8-4 3.9 1 5.5-5-2.6-5 2.6 1-5.5-4-3.9 5.6-.8L10 2Z"/>
                        </svg>
                    @endfor
                </span>
                <span class="font-bold text-ink-900">{{ number_format((float) $item->rating, 1) }}</span>
                <span class="text-ink-500">({{ $item->review_count }} verified)</span>
            </p>
        @endif
    </div>

    @if ($reviews->isEmpty())
        <p class="mt-4 rounded-xl border border-dashed border-ink-200 p-6 text-sm text-ink-500">
            No reviews yet. If you have been, yours would be the first.
        </p>
    @else
        <ul class="mt-5 divide-y divide-ink-100 border-y border-ink-100">
            @foreach ($reviews as $review)
                <li class="py-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="flex text-brand-500" aria-label="{{ $review->rating }} out of 5">
                            @for ($star = 1; $star <= 5; $star++)
                                <svg class="h-3.5 w-3.5" viewBox="0 0 20 20"
                                     fill="{{ $star <= $review->rating ? 'currentColor' : 'none' }}"
                                     stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <path d="m10 2 2.4 5 5.6.8-4 3.9 1 5.5-5-2.6-5 2.6 1-5.5-4-3.9 5.6-.8L10 2Z"/>
                                </svg>
                            @endfor
                        </span>

                        <span class="text-sm font-semibold text-ink-900">{{ $review->author_name }}</span>

                        @if ($review->author_country)
                            <span class="text-xs text-ink-500">{{ $review->author_country }}</span>
                        @endif

                        {{-- Only reviews an editor has actually checked carry the badge, and
                             only those feed the aggregate score. --}}
                        @if ($review->is_verified)
                            <span class="badge bg-emerald-50 text-emerald-700">Verified</span>
                        @endif

                        <time class="ml-auto text-xs text-ink-500" datetime="{{ $review->published_at?->toDateString() }}">
                            {{ $review->published_at?->format('M Y') }}
                        </time>
                    </div>

                    @if ($review->title)
                        <p class="mt-2 text-sm font-semibold text-ink-800">{{ $review->title }}</p>
                    @endif

                    @if ($review->body)
                        <p class="mt-1 text-sm leading-7 text-ink-600">{{ $review->body }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    {{-- Submission form. Everything sent here waits for moderation. --}}
    <details class="mt-6 rounded-xl border border-ink-100 bg-sand-50 p-5" @if ($errors->any()) open @endif>
        <summary class="cursor-pointer text-sm font-semibold text-ink-900">Write a review</summary>

        @if (session('review_status'))
            <p class="mt-3 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800">
                {{ session('review_status') }}
            </p>
        @endif

        <form method="POST" action="{{ route('reviews.store', ['type' => $type, 'slug' => $item->slug]) }}"
              class="mt-4 grid gap-3 sm:grid-cols-2">
            @csrf

            {{-- Honeypot: hidden from people, irresistible to bots. --}}
            <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

            <div>
                <label for="author_name" class="block text-xs font-medium text-ink-600">Your name</label>
                <input id="author_name" name="author_name" required maxlength="120" value="{{ old('author_name') }}"
                       class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-400 focus:outline-none">
            </div>

            <div>
                <label for="author_country" class="block text-xs font-medium text-ink-600">Country (optional)</label>
                <input id="author_country" name="author_country" maxlength="80" value="{{ old('author_country') }}"
                       class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-400 focus:outline-none">
            </div>

            <div>
                <label for="rating" class="block text-xs font-medium text-ink-600">Rating</label>
                <select id="rating" name="rating" required
                        class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-400 focus:outline-none">
                    @for ($star = 5; $star >= 1; $star--)
                        <option value="{{ $star }}" @selected(old('rating') == $star)>
                            {{ $star }} {{ \Illuminate\Support\Str::plural('star', $star) }}
                        </option>
                    @endfor
                </select>
            </div>

            <div>
                <label for="review_title" class="block text-xs font-medium text-ink-600">Title (optional)</label>
                <input id="review_title" name="title" maxlength="160" value="{{ old('title') }}"
                       class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-400 focus:outline-none">
            </div>

            <div class="sm:col-span-2">
                <label for="body" class="block text-xs font-medium text-ink-600">Your review</label>
                <textarea id="body" name="body" rows="4" required minlength="20" maxlength="4000"
                          class="mt-1 w-full rounded-lg border border-ink-200 px-3 py-2 text-sm focus:border-brand-400 focus:outline-none">{{ old('body') }}</textarea>
                @error('body')
                    <p class="mt-1 text-xs text-brand-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2 flex items-center justify-between gap-4">
                <p class="text-xs text-ink-500">Reviews are checked before they appear.</p>
                <button type="submit" class="btn-primary !py-2 text-xs">Submit review</button>
            </div>
        </form>
    </details>
</section>
