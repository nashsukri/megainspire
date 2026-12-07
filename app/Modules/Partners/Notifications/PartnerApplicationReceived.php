<?php

namespace App\Modules\Partners\Notifications;

use App\Modules\Partners\Models\Partner;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Acknowledgement email to a partner applicant. */
class PartnerApplicationReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Partner $partner)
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
        $partner = $this->partner->loadMissing('categories');

        return (new MailMessage)
            ->subject(__('Partner application received (:ref)', ['ref' => $partner->reference_no]))
            ->greeting(__('Dear :name,', ['name' => $partner->contact_person]))
            ->line(__('Thank you for applying to join the Mega Inspire partner network. Our team will review your application and may contact you to verify your details.'))
            ->line(__('Your reference number is **:ref**. Please quote it in any correspondence.', ['ref' => $partner->reference_no]))
            ->line(__('Applicant').': '.$partner->name)
            ->line(__('Service categories').': '.$partner->categories->map(fn ($c) => $c->translate('name'))->implode(', '))
            ->line(__('Submitting an application does not guarantee approval or engagement. Your details will not be shown publicly without approval and your consent.'))
            ->line(__('Your personal data is handled in accordance with our Privacy Policy and the Personal Data Protection Act 2010.'))
            ->salutation(__('Warm regards,')."\n".__('Mega Inspire Enterprise'));
    }
}
