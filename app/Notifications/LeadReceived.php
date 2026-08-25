<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Domain\Bookings\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells staff a new enquiry has arrived.
 *
 * Queued so a slow or unreachable mail server never delays the visitor's page response.
 * The enquiry is already stored before this is dispatched, so a failed send loses a
 * notification, never the lead itself.
 */
class LeadReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Lead $lead) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('New enquiry: '.$this->lead->subjectLabel())
            ->greeting('New enquiry')
            ->line($this->lead->name.' asked about **'.$this->lead->subjectLabel().'**.');

        if ($this->lead->message) {
            $mail->line('"'.$this->lead->message.'"');
        }

        foreach (array_filter([
            'Email' => $this->lead->email,
            'Phone' => $this->lead->phone,
            'People' => $this->lead->people,
            'Preferred date' => $this->lead->preferred_date?->format('j F Y'),
            'Language' => strtoupper($this->lead->preferred_language),
        ]) as $label => $value) {
            $mail->line("**{$label}:** {$value}");
        }

        return $mail
            ->action('Open in admin', url('/admin/leads/'.$this->lead->getKey().'/edit'))
            ->line('Enquiries are answered fastest within the first hour.');
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'lead_id' => $this->lead->getKey(),
            'name' => $this->lead->name,
            'subject' => $this->lead->subjectLabel(),
        ];
    }
}
