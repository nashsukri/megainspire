<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    /** Records whose history only Super Admins may read: the owner's company expenses. */
    public const SUPER_ADMIN_ONLY = ['company', 'expense', 'commitment'];

    protected $fillable = [
        'user_id', 'event', 'auditable_type', 'auditable_id',
        'old_values', 'new_values', 'ip_address', 'user_agent', 'url',
    ];

    protected function casts(): array
    {
        return ['old_values' => 'array', 'new_values' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    public function isVisibleTo(User $user): bool
    {
        return $user->isSuperAdmin() || ! in_array($this->auditable_type, self::SUPER_ADMIN_ONLY, true);
    }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->isSuperAdmin()) {
            $query->where(fn (Builder $q) => $q->whereNull('auditable_type')->orWhereNotIn('auditable_type', self::SUPER_ADMIN_ONLY));
        }
    }

    /** @param array<string, mixed> $old @param array<string, mixed> $new */
    public static function record(string $event, ?Model $subject = null, array $old = [], array $new = []): self
    {
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        return static::query()->create([
            'user_id' => Auth::id(),
            'event' => $event,
            'auditable_type' => $subject?->getMorphClass(),
            'auditable_id' => $subject?->getKey(),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 500, '') : null,
            'url' => $request ? Str::limit($request->fullUrl(), 2000, '') : null,
        ]);
    }
}
