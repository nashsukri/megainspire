<?php

namespace App\Modules\Crm\Notifications;

use App\Modules\Crm\Models\Inquiry;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Staff alert for a new inquiry: InspireONE bell notification (database) + email.
 * Contains only what staff need to triage; full details stay in InspireONE.
 */
class NewInquiryReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Inquiry $inquiry, public bool $mailOnly = false)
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
        $inquiry = $this->inquiry->loadMissing(['division', 'service']);

        return (new MailMessage)
            ->subject('New inquiry '.$inquiry->reference_no.' — '.($inquiry->company_name ?: $inquiry->full_name))
            ->greeting('New website inquiry')
            ->line('Reference: '.$inquiry->reference_no)
            ->line('From: '.$inquiry->full_name.($inquiry->company_name ? ' ('.$inquiry->company_name.')' : ''))
            ->line('Division: '.($inquiry->division?->name ?? '-').($inquiry->service ? ' / '.$inquiry->service->name : ''))
            ->line('Digital Event Solutions requested: '.($inquiry->includes_digital_solutions ? 'Yes' : 'No'))
            ->action('Open in InspireONE', $this->adminUrl());
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return FilamentNotification::make()
            ->title('New inquiry '.$this->inquiry->reference_no)
            ->body(($this->inquiry->company_name ?: $this->inquiry->full_name).' — '.($this->inquiry->division?->name ?? ''))
            ->icon('heroicon-o-inbox-arrow-down')
            ->actions([Action::make('view')->label('View')->url($this->adminUrl())])
            ->getDatabaseMessage();
    }

    private function adminUrl(): string
    {
        return url('/admin/inquiries/'.$this->inquiry->getKey());
    }
}
