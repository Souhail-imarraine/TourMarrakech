<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Shared\Models\ImageCredit;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Fetches openly-licensed photography and records its attribution.
 *
 * Wikimedia Commons is the source. It was chosen over Unsplash and Pexels for three
 * reasons: it needs no API key (so this works on a fresh clone with no secrets), every
 * file carries explicit machine-readable licence and author metadata, and it holds good
 * photographs of precisely the landmarks this site is about.
 *
 * Nothing is downloaded without also writing an ImageCredit row. That is deliberate: for
 * CC BY and CC BY-SA the attribution is a condition of use, not a nicety, so an image
 * without a recorded credit would be one we are not entitled to display.
 */
class ImageFetcher
{
    private const ENDPOINT = 'https://commons.wikimedia.org/w/api.php';

    private const USER_AGENT = 'MarrakechDiscovery/1.0 (educational tourism project; contact via site)';

    /**
     * Licence prefixes we will use, matched against the licence string with all
     * punctuation and spacing removed ("CC BY-SA 3.0" → "ccbysa30").
     */
    private const ACCEPTED = ['cc0', 'ccby', 'publicdomain', 'pd'];

    /**
     * Downloads the best match for a search term.
     *
     * @return string|null Public-relative path, or null when nothing suitable was found.
     */
    public function fetch(string $query, string $slug, int $width = 1600): ?string
    {
        // Sticky across the whole attempt: request() resets lastError per call, so a 429
        // followed by one successful lookup used to be reported as "nothing suitable
        // found". Those need opposite responses from an operator — wait, or widen the
        // search — so they must not be conflated.
        $this->attemptError = null;

        $candidates = $this->search($query);
        $this->rememberError();

        foreach ($candidates as $title) {
            $info = $this->imageInfo($title, $width);
            $this->rememberError();

            if ($info === null || ! $this->licenceIsAcceptable($info['licence'])) {
                continue;
            }

            $path = $this->download($info['url'], $slug);

            if ($path === null) {
                continue;
            }

            ImageCredit::updateOrCreate(['path' => $path], [
                'title' => $info['title'],
                'author' => $info['author'],
                'licence' => $info['licence'],
                'licence_url' => $info['licence_url'],
                'source' => 'Wikimedia Commons',
                'source_url' => $info['descriptionurl'],
                // CC0 and public-domain files may be used without a visible credit; we
                // still store one, but only force display where the licence requires it.
                'requires_attribution' => ! Str::contains(Str::lower($info['licence']), ['cc0', 'public domain', 'pd-']),
            ]);

            return $path;
        }

        return null;
    }

    /** @return list<string> File titles, best first. */
    private function search(string $query): array
    {
        $response = $this->request([
            'action' => 'query',
            'generator' => 'search',
            'gsrsearch' => "{$query} filetype:bitmap",
            'gsrnamespace' => 6,
            'gsrlimit' => 8,
            'prop' => 'imageinfo',
            'iiprop' => 'url',
            'format' => 'json',
        ]);

        $pages = $response['query']['pages'] ?? [];

        // Preserve the API's relevance order, which the keyed page map loses.
        $sorted = collect($pages)->sortBy('index')->values();

        return $sorted->pluck('title')->filter()->all();
    }

    /** @return array<string, string|null>|null */
    private function imageInfo(string $title, int $width): ?array
    {
        $response = $this->request([
            'action' => 'query',
            'titles' => $title,
            'prop' => 'imageinfo',
            'iiprop' => 'url|extmetadata',
            'iiurlwidth' => $width,
            'format' => 'json',
        ]);

        $page = collect($response['query']['pages'] ?? [])->first();
        $info = $page['imageinfo'][0] ?? null;

        if ($info === null) {
            return null;
        }

        $meta = $info['extmetadata'] ?? [];

        return [
            'url' => $info['thumburl'] ?? $info['url'] ?? null,
            'descriptionurl' => $info['descriptionurl'] ?? null,
            'title' => strip_tags((string) ($meta['ObjectName']['value'] ?? Str::after($title, 'File:'))),
            'author' => trim(strip_tags((string) ($meta['Artist']['value'] ?? ''))) ?: null,
            'licence' => (string) ($meta['LicenseShortName']['value'] ?? ''),
            'licence_url' => $meta['LicenseUrl']['value'] ?? null,
        ];
    }

    /**
     * Commons writes licences in several shapes — "CC BY 4.0", "CC BY-SA 3.0",
     * "CC0", "Public domain" — so the string is normalised before matching rather than
     * compared against one spelling.
     */
    private function licenceIsAcceptable(string $licence): bool
    {
        $licence = Str::lower(trim($licence));

        if ($licence === '') {
            return false;
        }

        // NonCommercial and NoDerivatives are excluded: this is a commercial tourism site,
        // and NoDerivatives would forbid the resizing the image pipeline performs.
        if (preg_match('/\b(nc|nd)\b/', $licence) === 1) {
            return false;
        }

        if (Str::contains($licence, ['noncommercial', 'no derivative', 'fair use', 'non-free'])) {
            return false;
        }

        $compact = preg_replace('/[^a-z0-9]/', '', $licence) ?? '';

        return Str::startsWith($compact, self::ACCEPTED);
    }

    private function download(?string $url, string $slug): ?string
    {
        if ($url === null) {
            return null;
        }

        $relative = "images/photos/{$slug}.jpg";
        $absolute = public_path($relative);

        if (! is_dir(dirname($absolute))) {
            mkdir(dirname($absolute), 0755, true);
        }

        try {
            $response = Http::withHeaders(['User-Agent' => self::USER_AGENT])
                ->timeout(30)
                ->get($url);

            if (! $response->successful()) {
                return null;
            }

            $body = $response->body();

            // Guard against an HTML error page being written out as a .jpg.
            if (strlen($body) < 8000 || ! @imagecreatefromstring($body)) {
                return null;
            }

            file_put_contents($absolute, $body);
        } catch (\Throwable) {
            return null;
        }

        return $relative;
    }

    /**
     * The last transport failure, if any.
     *
     * Kept so callers can tell "the API said there is nothing" apart from "the request
     * never got through". Collapsing those two into an empty array made a rate-limited
     * run look like a content problem, which cost real debugging time.
     */
    private ?string $lastError = null;

    /** The first transport failure seen during the current fetch() attempt. */
    private ?string $attemptError = null;

    public function lastError(): ?string
    {
        return $this->attemptError ?? $this->lastError;
    }

    private function rememberError(): void
    {
        $this->attemptError ??= $this->lastError;
    }

    /** @return array<string, mixed> */
    private function request(array $params): array
    {
        $this->lastError = null;

        try {
            $response = Http::withHeaders(['User-Agent' => self::USER_AGENT])
                ->timeout(20)
                // Wikimedia throttles bursts; back off generously rather than hammering.
                ->retry(3, 1500, throw: false)
                ->get(self::ENDPOINT, $params);

            if (! $response->successful()) {
                $this->lastError = "HTTP {$response->status()}";

                return [];
            }

            $payload = (array) $response->json();

            // MediaWiki reports throttling and malformed queries in the body with a 200
            // status, so a successful HTTP code is not on its own a successful call.
            if (isset($payload['error'])) {
                $this->lastError = 'API error: '.($payload['error']['code'] ?? 'unknown');

                return [];
            }

            if (isset($payload['warnings'])) {
                $this->lastError = 'API warning: '.json_encode($payload['warnings']);
            }

            return $payload;
        } catch (\Throwable $e) {
            $this->lastError = Str::limit($e->getMessage(), 120);

            return [];
        }
    }
}
