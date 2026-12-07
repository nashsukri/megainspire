<?php

namespace App\Filament\Support;

use App\Modules\Integrations\Bcl\BclLinkService;
use Closure;
use Filament\Forms\Components\TextInput;

/** URL field accepting only https links on BCL.my or a host allowed in Settings → BCL Configuration. */
final class BclUrl
{
    public static function field(string $name): TextInput
    {
        return TextInput::make($name)
            ->url()
            ->maxLength(2048)
            ->placeholder('https://bcl.my/…')
            ->rule(self::rule());
    }

    public static function rule(): Closure
    {
        return fn () => function (string $attribute, mixed $value, Closure $fail): void {
            if (filled($value) && ! app(BclLinkService::class)->isAllowedUrl((string) $value)) {
                $fail('Use an https link on bcl.my or on a host allowed in Settings → BCL Configuration.');
            }
        };
    }
}
