<?php

namespace App\Filament\Resources;

use Closure;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;

/**
 * Base for InspireONE resources.
 * Records use numeric keys: malformed URLs (e.g. /admin/partners/create when creation is
 * disabled) resolve to 404 instead of a PostgreSQL type error.
 */
abstract class BaseResource extends Resource
{
    public static function resolveRecordRouteBinding(int|string $key, ?Closure $modifyQuery = null): ?Model
    {
        if (in_array(static::getRecordRouteKeyName(), [null, 'id'], true) && ! ctype_digit((string) $key)) {
            return null;
        }

        return parent::resolveRecordRouteBinding($key, $modifyQuery);
    }
}
