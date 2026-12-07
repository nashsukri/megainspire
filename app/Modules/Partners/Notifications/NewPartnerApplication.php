<?php

namespace App\Modules\Partners\Notifications;

use App\Modules\Partners\Models\Partner;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Reviewer alert for a new partner application: InspireONE bell + email. */
class NewPartnerApplication extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Partner $partner, public bool $mailOnly = false)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return $this->mailOnly ? ['mail'] : ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $partner = $this->partner->loadMissing('categories');

        return (new MailMessage)
            ->subject('New partner application '.$partner->reference_no.' — '.$partner->name)
            ->greeting('New partner application')
            ->line('Reference: '.$partner->reference_no)
            ->line('Applicant: '.$partner->name.' ('.$partner->applicant_type->getLabel().')')
            ->line('Categories: '.$partner->categories->pluck('name')->implode(', '))
            ->line('State: '.$partner->state->getLabel())
            ->action('Review in InspireONE', $this->adminUrl());
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return FilamentNotification::make()
            ->title('New partner application '.$this->partner->reference_no)
            ->body($this->partner->name)
            ->icon('heroicon-o-user-plus')
            ->actions([Action::make('view')->label('Review')->url($this->adminUrl())])
            ->getDatabaseMessage();
    }

    private function adminUrl(): string
    {
        return url('/admin/partners/'.$this->partner->getKey());
    }
}
