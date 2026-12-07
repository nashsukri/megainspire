<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Who receives website notifications. SMTP credentials are server configuration (.env)
 * and are shown here read-only, without passwords.
 */
class EmailSettings extends SettingsPage
{
    protected static array $groups = ['contact'];

    protected static ?string $navigationLabel = 'Email Configuration';

    protected static ?string $title = 'Email Configuration';

    protected static ?string $slug = 'settings/email';

    protected static ?int $navigationSort = 50;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected function fields(): array
    {
        $mailer = config('mail.default');

        return [
            Section::make('Notifications')->schema([
                TextInput::make('contact.notification_email')->label('Team mailbox for new inquiries and partner applications')
                    ->email()->maxLength(190)
                    ->helperText('Staff with the relevant permissions also receive InspireONE notifications.'),
            ]),
            Section::make('Mail server (read-only)')
                ->description('Configured on the server in the .env file (MAIL_*). Passwords are never shown or stored in InspireONE.')
                ->columns(3)
                ->schema([
                    TextEntry::make('mailer')->state($mailer),
                    TextEntry::make('host')->state(config("mail.mailers.{$mailer}.host") ?? '—'),
                    TextEntry::make('from')->label('From address')->state(config('mail.from.address').' ('.config('mail.from.name').')'),
                ]),
        ];
    }

    protected function mutateBeforeSave(string $group, array $values): array
    {
        return ['notification_email' => $values['notification_email'] ?? null];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendTest')
                ->label('Send test email')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription(fn () => 'A test message will be sent to '.auth()->user()->email.'.')
                ->action(function (): void {
                    try {
                        Mail::raw('This is a test email from InspireONE. Email delivery is working.', function ($message): void {
                            $message->to(auth()->user()->email)->subject('InspireONE test email');
                        });
                        Notification::make()->success()->title('Test email sent')->send();
                    } catch (Throwable $e) {
                        report($e);
                        Notification::make()->danger()->title('Email could not be sent')->body('Check the MAIL_* settings on the server.')->send();
                    }
                }),
        ];
    }
}
