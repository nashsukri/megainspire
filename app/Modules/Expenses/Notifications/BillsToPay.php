<?php

namespace App\Modules\Expenses\Notifications;

use App\Models\User;
use App\Modules\Expenses\Support\UnpaidBill;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * The bills are looked up when the message is sent, so personal bills never sit in the queue or in the
 * list of failed jobs, and a bill paid in the meantime is left out.
 */
class BillsToPay extends Notification implements ShouldQueue
{
    use Queueable;

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function shouldSend(User $notifiable, string $channel): bool
    {
        return UnpaidBill::for($notifiable)->isNotEmpty();
    }

    public function toMail(User $notifiable): MailMessage
    {
        $bills = UnpaidBill::for($notifiable);

        return (new MailMessage)
            ->subject(self::summary($bills))
            ->markdown('mail.bills-to-pay', [
                'name' => $notifiable->name,
                'groups' => $bills->groupBy(fn (UnpaidBill $bill) => $bill->isOverdue() ? 'Overdue' : 'Due soon'),
                'total' => $bills->sum('amount'),
                'url' => self::url($bills),
            ]);
    }

    /** @return array<string, mixed> */
    public function toDatabase(User $notifiable): array
    {
        $bills = UnpaidBill::for($notifiable);

        return FilamentNotification::make()
            ->title(self::summary($bills))
            ->icon('heroicon-o-calendar-days')
            ->actions([Action::make('view')->label('See bills')->url(self::url($bills))])
            ->getDatabaseMessage();
    }

    /**
     * The month of the oldest bill, which can be an earlier month or the next one.
     *
     * @param  Collection<int, UnpaidBill>  $bills
     */
    private static function url(Collection $bills): string
    {
        return url('/admin/commitments?month='.$bills->first()->due->format('Y-m'));
    }

    /**
     * Counts only: subjects show up on locked screens.
     *
     * @param  Collection<int, UnpaidBill>  $bills
     */
    private static function summary(Collection $bills): string
    {
        $overdue = $bills->filter->isOverdue()->count();
        $soon = $bills->count() - $overdue;

        return 'Bills to pay: '.collect([
            $overdue > 0 ? "$overdue overdue" : null,
            $soon > 0 ? "$soon due soon" : null,
        ])->filter()->implode(', ');
    }
}
