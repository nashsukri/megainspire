<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\Setting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Cached key/value settings managed from InspireONE (company profile, contact, social, BCL URLs...).
 * Keys use dot notation: "<group>.<key>", e.g. "contact.email". Never store secrets here.
 */
class SettingsRepository
{
    public const CACHE_KEY = 'inspireone.settings';

    /** @var array<string, array<string, mixed>>|null */
    protected ?array $loaded = null;

    public function get(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->all(), $key, $default);
    }

    /** @return array<string, mixed> */
    public function group(string $group): array
    {
        return $this->all()[$group] ?? [];
    }

    public function set(string $key, mixed $value, string $type = 'string'): void
    {
        [$group, $name] = explode('.', $key, 2);

        Setting::query()->updateOrCreate(
            ['group' => $group, 'key' => $name],
            ['value' => $value, 'type' => $type],
        );

        $this->flush();
    }

    /** @param array<string, mixed> $values  key => value within one group */
    public function setMany(string $group, array $values): void
    {
        foreach ($values as $name => $value) {
            Setting::query()->updateOrCreate(['group' => $group, 'key' => $name], ['value' => $value]);
        }

        $this->flush();
    }

    /** @return array<string, array<string, mixed>> */
    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        return $this->loaded = Cache::rememberForever(self::CACHE_KEY, function (): array {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            $settings = [];
            foreach (Setting::query()->get(['group', 'key', 'value']) as $setting) {
                $settings[$setting->group][$setting->key] = $setting->value;
            }

            return $settings;
        });
    }

    public function flush(): void
    {
        $this->loaded = null;
        Cache::forget(self::CACHE_KEY);
    }
}
