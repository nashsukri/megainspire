<?php

namespace App\Modules\Expenses\Concerns;

use App\Models\User;
use App\Modules\Core\Concerns\Auditable;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Expenses\Models\Company;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A record that is personal (no company) or belongs to a company. Personal records are private to
 * their owner and never enter the audit log.
 */
trait PersonalOrCompany
{
    use Auditable {
        writeAudit as private writeAuditEntry;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function isPersonal(): bool
    {
        return $this->company_id === null;
    }

    public function ledgerName(): string
    {
        return $this->company?->name ?? 'Personal';
    }

    /** @param array<string, mixed> $old @param array<string, mixed> $new */
    protected function writeAudit(string $event, array $old, array $new): void
    {
        // Moved between personal and company: log the move, not the details of the personal side.
        if ($event === 'updated' && array_key_exists('company_id', $old) && ($old['company_id'] === null || $this->isPersonal())) {
            AuditLog::record($event, $this, ['company_id' => $old['company_id']], ['company_id' => $this->company_id]);

            return;
        }

        if (! $this->isPersonal()) {
            $this->writeAuditEntry($event, $old, $new);
        }
    }
}
