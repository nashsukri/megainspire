<?php

namespace App\Filament\Pages\Settings;

use App\Modules\Events\Enums\BclLinkType;
use BackedEnum;
use Closure;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

/**
 * BCL.my Phase 1: URL-based integration only. Site-wide links (e.g. consultation booking) live here;
 * event-specific links are managed on each event. No API credentials are stored.
 */
class BclSettings extends SettingsPage
{
    protected static array $groups = ['bcl'];

    protected static ?string $navigationLabel = 'BCL Configuration';

    protected static ?string $title = 'BCL.my Configuration';

    protected static ?string $slug = 'settings/bcl';

    protected static ?int $navigationSort = 60;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    public const HOST_PATTERN = '/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/';

    protected function fields(): array
    {
        $link = fn (BclLinkType $type, string $help) => TextInput::make("bcl.{$type->value}_url")
            ->label($type->getLabel())
            ->url()
            ->maxLength(2048)
            ->placeholder('https://main.bcl.my/...')
            ->helperText($help)
            ->rule(fn (Get $get) => self::bclUrlRule($get('bcl.extra_allowed_hosts') ?? []));

        return [
            Section::make('Platform')->columns(2)->schema([
                TextInput::make('bcl.base_url')->label('BCL.my base URL')->url()->required()->maxLength(255)
                    ->rule(fn (Get $get) => self::bclUrlRule($get('bcl.extra_allowed_hosts') ?? [])),
                TagsInput::make('bcl.extra_allowed_hosts')->label('Additional allowed hosts')
                    ->placeholder('e.g. events.bcl.my')
                    ->nestedRecursiveRules(['regex:'.self::HOST_PATTERN])
                    ->helperText('Links are only accepted on https and on bcl.my hosts. Add another host only if BCL.my confirms it is theirs.'),
            ]),
            Section::make('Site-wide links')
                ->description('Shown on the website where relevant (e.g. "Book a Consultation"). Event registration and ticket links are set on each event.')
                ->columns(2)
                ->schema([
                    $link(BclLinkType::Consultation, 'Used by "Book a Consultation" buttons.'),
                    $link(BclLinkType::ParticipantAccess, 'Participant login / programme access.'),
                    $link(BclLinkType::Certificate, 'Where participants retrieve e-certificates, if supported.'),
                    $link(BclLinkType::Registration, 'Optional: BCL.my listing of all Mega Inspire events.'),
                ]),
            Section::make('API integration')->schema([
                TextEntry::make('api_status')->hiddenLabel()->state(
                    'Not configured. Live integration (event sync, registration counts, attendance, certificates) will be built only '
                    .'after BCL.my provides official API documentation and credentials. Credentials will be stored in the server environment, not here.'
                ),
            ]),
        ];
    }

    /** Validates against the built-in hosts plus the extra hosts being saved in the same form. */
    public static function bclUrlRule(array $extraHosts): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($extraHosts): void {
            if (blank($value)) {
                return;
            }

            $parts = parse_url((string) $value);
            $host = strtolower($parts['host'] ?? '');
            $allowed = array_map('strtolower', array_merge(config('inspireone.bcl.allowed_hosts', []), $extraHosts));
            $hostOk = collect($allowed)->contains(fn ($h) => $host === $h || str_ends_with($host, '.'.$h));

            if (($parts['scheme'] ?? null) !== 'https' || ! $hostOk) {
                $fail('Use an https link on a BCL.my host ('.implode(', ', $allowed).').');
            }
        };
    }
}
