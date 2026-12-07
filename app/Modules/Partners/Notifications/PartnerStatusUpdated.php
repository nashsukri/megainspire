<?php

namespace App\Modules\Partners\Notifications;

use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Decision email to the applicant. Internal remarks are never included;
 * reviewers contact the applicant directly when explanation is appropriate.
 */
class PartnerStatusUpdated extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Partner $partner, public PartnerStatus $status)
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
        $ref = $this->partner->reference_no;

        $message = (new MailMessage)
            ->subject(__('Update on your partner application (:ref)', ['ref' => $ref]))
            ->greeting(__('Dear :name,', ['name' => $this->partner->contact_person]));

        match ($this->status) {
            PartnerStatus::Approved => $message
                ->line(__('We are pleased to inform you that your application :ref has been approved. You are now part of the Mega Inspire partner network.', ['ref' => $ref]))
                ->line(__('Our team will contact you when a suitable project or requirement arises. Approval does not guarantee a minimum volume of work.')),
            PartnerStatus::Rejected => $message
                ->line(__('Thank you for your interest in the Mega Inspire partner network. After review, we are unable to approve application :ref at this time.', ['ref' => $ref]))
                ->line(__('You are welcome to apply again in the future.')),
            default => $message
                ->line(__('Your partner account :ref has been suspended. Please contact us if you have any questions.', ['ref' => $ref])),
        };

        return $message->salutation(__('Warm regards,')."\n".__('Mega Inspire Enterprise'));
    }
}
