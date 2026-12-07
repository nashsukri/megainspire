<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Modules\Core\Models\AuditLog;
use Filament\Resources\Pages\EditRecord;
use Spatie\Permission\PermissionRegistrar;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    /** @var list<string> */
    private array $before = [];

    public function getTitle(): string
    {
        return 'Edit role: '.RoleResource::label($this->getRecord());
    }

    protected function beforeSave(): void
    {
        $this->before = $this->getRecord()->permissions()->pluck('name')->sort()->values()->all();
    }

    protected function afterSave(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $after = $this->getRecord()->permissions()->pluck('name')->sort()->values()->all();

        if ($after !== $this->before) {
            AuditLog::record('role_permissions_updated', $this->getRecord(),
                ['removed' => array_values(array_diff($this->before, $after))],
                ['added' => array_values(array_diff($after, $this->before))]);
        }
    }
}
