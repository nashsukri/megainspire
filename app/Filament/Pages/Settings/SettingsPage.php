<?php

namespace App\Filament\Pages\Settings;

use App\Modules\Core\Services\SettingsRepository;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use UnitEnum;

/**
 * Base for InspireONE settings screens. Fields are named "<group>.<key>" and stored in the
 * settings table through SettingsRepository (cached, audited). Secrets never belong here:
 * credentials stay in the server environment (.env).
 */
abstract class SettingsPage extends Page
{
    /** @var list<string> setting groups edited by this page */
    protected static array $groups = [];

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** @return array<Component> */
    abstract protected function fields(): array;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('settings.manage');
    }

    public function mount(): void
    {
        $settings = app(SettingsRepository::class);

        $this->form->fill(collect(static::$groups)->mapWithKeys(fn (string $group) => [$group => $settings->group($group)])->all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components($this->fields())->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Save changes')->submit('save')->keyBindings(['mod+s']),
                    ])->sticky(),
                ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $state = $this->form->getState();
        $settings = app(SettingsRepository::class);

        foreach (static::$groups as $group) {
            $values = $this->mutateBeforeSave($group, $state[$group] ?? []);
            if ($values !== []) {
                $settings->setMany($group, $values);
            }
        }

        $this->afterSave();

        Notification::make()->success()->title('Settings saved')->send();
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    protected function mutateBeforeSave(string $group, array $values): array
    {
        return $values;
    }

    protected function afterSave(): void {}
}
