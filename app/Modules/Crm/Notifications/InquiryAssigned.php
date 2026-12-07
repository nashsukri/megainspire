<?php

namespace App\Modules\Crm\Notifications;

use App\Models\User;
use App\Modules\Crm\Models\Inquiry;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InquiryAssigned extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Inquiry $inquiry, public User $by)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Inquiry '.$this->inquiry->reference_no.' assigned to you')
            ->greeting('Hello '.$notifiable->name)
            ->line($this->by->name.' assigned inquiry '.$this->inquiry->reference_no.' to you.')
            ->line('Client: '.($this->inquiry->company_name ?: $this->inquiry->full_name))
            ->action('Open in InspireONE', url('/admin/inquiries/'.$this->inquiry->getKey()));
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return FilamentNotification::make()
            ->title('Inquiry '.$this->inquiry->reference_no.' assigned to you')
            ->body(($this->inquiry->company_name ?: $this->inquiry->full_name).' — by '.$this->by->name)
            ->icon('heroicon-o-user-plus')
            ->actions([Action::make('view')->label('View')->url(url('/admin/inquiries/'.$this->inquiry->getKey()))])
            ->getDatabaseMessage();
    }
}
