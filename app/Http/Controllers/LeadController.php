<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Bookings\Models\Lead;
use App\Domain\Shared\Models\ContentModel;
use App\Models\User;
use App\Notifications\LeadReceived;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

/**
 * Enquiry form submissions (master prompt §17).
 *
 * Deliberately not a booking: nothing is reserved and no money is taken. The visitor gets
 * an honest "we will reply", staff get a notification, and the enquiry becomes a booking
 * only when someone confirms availability.
 */
class LeadController extends Controller
{
    public function store(Request $request, string $type, string $slug): RedirectResponse
    {
        $subject = $this->resolveSubject($type, $slug);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required_without:phone', 'nullable', 'email:rfc', 'max:255'],
            'phone' => ['required_without:email', 'nullable', 'string', 'max:40'],
            'message' => ['nullable', 'string', 'max:2000'],
            'people' => ['nullable', 'integer', 'min:1', 'max:60'],
            'preferred_date' => ['nullable', 'date', 'after_or_equal:today'],
            'preferred_language' => ['nullable', 'string', 'in:en,fr,ar,es'],
            // Honeypot: hidden from people, irresistible to bots.
            'company' => ['prohibited'],
        ], [
            'email.required_without' => 'Please give us either an email address or a phone number.',
            'preferred_date.after_or_equal' => 'Please choose a date that has not already passed.',
        ]);

        $lead = Lead::create([
            ...collect($validated)->except('company')->all(),
            'leadable_type' => $subject?->getMorphClass(),
            'leadable_id' => $subject?->getKey(),
            'channel' => 'form',
            'status' => 'new',
            'source_url' => $request->headers->get('referer'),
            'utm_source' => $request->query('utm_source'),
            'utm_medium' => $request->query('utm_medium'),
            'utm_campaign' => $request->query('utm_campaign'),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 512),
        ]);

        $this->notifyStaff($lead);

        return back()
            ->with('lead_status', 'Thank you — we have your enquiry and will reply within 24 hours.')
            ->withFragment('enquire');
    }

    private function resolveSubject(string $type, string $slug): ?ContentModel
    {
        $class = Relation::getMorphedModel($type);

        abort_unless($class !== null && is_subclass_of($class, ContentModel::class), 404);

        return $class::query()->published()->where('slug', $slug)->firstOrFail();
    }

    /**
     * Notifies staff who can actually act on the enquiry.
     *
     * Queued, so a slow mail server never delays the visitor's response — the enquiry is
     * already safely stored by this point either way.
     */
    private function notifyStaff(Lead $lead): void
    {
        $recipients = User::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'editor']))
            ->get();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new LeadReceived($lead));
        }
    }
}
