<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Database\Eloquent\Model;

/**
 * Builds wa.me deep links with a prefilled enquiry (master prompt §18).
 *
 * The business number lives in config, never in a template, so it is set once per
 * environment and no personal number can leak into markup by accident — which is what §18
 * means by not exposing private numbers unnecessarily.
 *
 * The message is prefilled but fully editable by the sender: it names the thing they were
 * looking at, so whoever answers has context instead of "hi, how much?".
 */
class WhatsAppLinkBuilder
{
    public function isEnabled(): bool
    {
        return filled(config('marrakech.whatsapp.number'));
    }

    /**
     * @param  array{date?: string|null, people?: int|null, language?: string|null}  $details
     */
    public function for(?Model $subject = null, array $details = []): ?string
    {
        if (! $this->isEnabled()) {
            return null;
        }

        $number = preg_replace('/\D+/', '', (string) config('marrakech.whatsapp.number'));

        return 'https://wa.me/'.$number.'?text='.rawurlencode($this->message($subject, $details));
    }

    /** @param array<string, mixed> $details */
    private function message(?Model $subject, array $details): string
    {
        $lines = [config('marrakech.whatsapp.greeting')];

        if ($subject !== null && method_exists($subject, 'translatedTitle')) {
            $lines[] = '';
            $lines[] = 'Enquiry: '.$subject->translatedTitle();

            if (method_exists($subject, 'url')) {
                $lines[] = $subject->url();
            }
        }

        $facts = array_filter([
            'Date' => $details['date'] ?? null,
            'People' => $details['people'] ?? null,
            'Language' => $details['language'] ?? null,
        ], static fn ($value) => $value !== null && $value !== '');

        if ($facts !== []) {
            $lines[] = '';

            foreach ($facts as $label => $value) {
                $lines[] = "{$label}: {$value}";
            }
        }

        return implode("\n", $lines);
    }
}
