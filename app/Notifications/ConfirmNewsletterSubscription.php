<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Domain\Shared\Models\NewsletterSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The confirmation half of double opt-in (master prompt §31).
 *
 * This is the only message a pending subscriber ever receives. Until they click the link
 * they stay `pending` and are excluded from every mailing by the `mailable` scope, which
 * is what makes the opt-in genuine rather than decorative — somebody typing a stranger's
 * address into the footer cannot subscribe them.
 */
class ConfirmNewsletterSubscription extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly NewsletterSubscriber $subscriber) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirm your subscription to '.config('marrakech.brand.name'))
            ->greeting('One click and you are in')
            ->line('Please confirm you want travel guides and tips for Marrakech from us.')
            ->action('Confirm subscription', route('newsletter.confirm', $this->subscriber->confirmation_token))
            ->line('If you did not enter your address on our site, ignore this email — '
                .'nothing further will be sent and the request expires on its own.');
    }
}
