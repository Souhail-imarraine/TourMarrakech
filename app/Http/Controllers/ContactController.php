<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Bookings\Models\Lead;
use App\Http\Controllers\Concerns\BuildsPageMetadata;
use App\Models\User;
use App\Notifications\LeadReceived;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

/**
 * General contact (master prompt §31).
 *
 * Distinct from the enquiry forms on listings: this one is not about a specific activity,
 * so the lead is stored with no subject attached. It shares the Lead table so that
 * everything a visitor sends arrives in one place for staff.
 */
class ContactController extends Controller
{
    use BuildsPageMetadata;

    public function show(): View
    {
        $trail = $this->trail(['Contact', null]);

        return view('pages.contact', [
            'seo' => $this->seo()->forPage(
                'Contact us',
                'Questions about visiting Marrakech, a correction to a guide, or a partnership — reach the team here.',
                route('contact'),
            ),
            'schema' => $this->pageSchema($trail),
            'breadcrumbs' => $trail,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'subject' => ['required', 'string', 'in:general,correction,partnership,press'],
            'message' => ['required', 'string', 'min:10', 'max:4000'],
            // Honeypot: hidden from people, irresistible to bots.
            'company' => ['prohibited'],
        ]);

        $lead = Lead::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            // The subject is prefixed so staff can triage without opening every message.
            'message' => '['.$validated['subject'].'] '.$validated['message'],
            'channel' => 'form',
            'status' => 'new',
            'source_url' => $request->headers->get('referer'),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 512),
        ]);

        $this->notifyStaff($lead);

        return back()
            ->with('contact_status', 'Thank you — your message is with us and we reply within two working days.')
            ->withFragment('contact-form');
    }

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
