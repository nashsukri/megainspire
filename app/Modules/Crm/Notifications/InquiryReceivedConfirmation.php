<?php

namespace App\Modules\Crm\Notifications;

use App\Modules\Crm\Models\Inquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Confirmation email sent to the customer after submitting an inquiry. */
class InquiryReceivedConfirmation extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Inquiry $inquiry)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $inquiry = $this->inquiry->loadMissing(['division.translations', 'service.translations']);

        $message = (new MailMessage)
            ->subject(__('We have received your inquiry (:ref)', ['ref' => $inquiry->reference_no]))
            ->greeting(__('Dear :name,', ['name' => $inquiry->full_name]))
            ->line(__('Thank you for contacting Mega Inspire. We have received your inquiry and a consultant will contact you shortly.'))
            ->line(__('Your reference number is **:ref**. Please quote it in any correspondence.', ['ref' => $inquiry->reference_no]))
            ->line('**'.__('Summary').'**')
            ->line(__('Division').': '.($inquiry->division?->translate('name') ?? '-'));

        if ($inquiry->service) {
            $message->line(__('Service').': '.$inquiry->service->translate('name'));
        }
        if ($inquiry->event_name) {
            $message->line(__('Event / Programme').': '.$inquiry->event_name);
        }
        if ($inquiry->proposed_date) {
            $message->line(__('Proposed date').': '.$inquiry->proposed_date->translatedFormat('j F Y'));
        }

        return $message
            ->line(__('Your personal data is handled in accordance with our Privacy Policy and the Personal Data Protection Act 2010.'))
            ->action(__('Visit Mega Inspire'), url('/'))
            ->salutation(__('Warm regards,')."\n".__('Mega Inspire Enterprise'));
    }
}
