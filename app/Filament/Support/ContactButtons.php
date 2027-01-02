<?php

namespace App\Filament\Support;

use Closure;
use Filament\Actions\Action;
use Filament\Schemas\Components\Actions;
use Filament\Support\Icons\Heroicon;

/** One-tap Call, WhatsApp and Email for a record with `phone` and `email`. Nothing is sent from here. */
final class ContactButtons
{
    public static function make(): Actions
    {
        $link = fn (string $name, string $label, Heroicon $icon, Closure $url) => Action::make($name)
            ->label($label)->icon($icon)->color('gray')->url($url)
            ->visible(fn ($record) => $url($record) !== null);

        return Actions::make([
            $link('call', 'Call', Heroicon::OutlinedPhone, fn ($record) => self::callUrl($record->phone)),
            $link('whatsapp', 'WhatsApp', Heroicon::OutlinedChatBubbleLeftRight, fn ($record) => self::whatsappUrl($record->phone))
                ->openUrlInNewTab(),
            $link('email', 'Email', Heroicon::OutlinedEnvelope, fn ($record) => filled($record->email) ? 'mailto:'.$record->email : null),
        ])->columnSpanFull()->extraAttributes(['class' => 'mi-contact']);
    }

    public static function callUrl(?string $phone): ?string
    {
        $number = preg_replace('/[^0-9+]/', '', (string) $phone);

        return $number === '' ? null : 'tel:'.$number;
    }

    /** WhatsApp needs the country code: Malaysian numbers written as 012-345 6789 get 60 in front. */
    public static function whatsappUrl(?string $phone): ?string
    {
        $international = str_starts_with(trim((string) $phone), '+');
        $number = preg_replace('/\D/', '', (string) $phone);
        if (! $international && str_starts_with($number, '0') && ! str_starts_with($number, '00')) {
            $number = '6'.$number;
        }

        return strlen($number) < 9 ? null : 'https://wa.me/'.ltrim($number, '0');
    }
}
