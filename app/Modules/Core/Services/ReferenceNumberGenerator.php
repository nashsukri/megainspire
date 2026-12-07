<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\ReferenceSequence;
use Illuminate\Support\Facades\DB;

/**
 * Issues sequential, human-readable reference numbers such as MI-LD-2026-00001.
 *
 * Atomicity: the sequence row is created with an upsert (safe under concurrency thanks to the
 * UNIQUE(prefix, year) constraint) and then locked with SELECT ... FOR UPDATE inside a transaction,
 * so two concurrent requests can never receive the same number. If called inside an outer
 * transaction, the lock is held until that transaction commits.
 */
class ReferenceNumberGenerator
{
    public function next(string $prefix, ?int $year = null): string
    {
        $year ??= (int) now()->format('Y');
        $padding = (int) config('inspireone.references.padding', 5);

        $number = DB::transaction(function () use ($prefix, $year): int {
            ReferenceSequence::query()->insertOrIgnore([
                'prefix' => $prefix,
                'year' => $year,
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $sequence = ReferenceSequence::query()
                ->where('prefix', $prefix)
                ->where('year', $year)
                ->lockForUpdate()
                ->firstOrFail();

            $sequence->last_number++;
            $sequence->save();

            return $sequence->last_number;
        }, attempts: 3);

        return sprintf('%s-%d-%s', $prefix, $year, str_pad((string) $number, $padding, '0', STR_PAD_LEFT));
    }

    public function nextInquiryReference(): string
    {
        return $this->next(config('inspireone.references.inquiry', 'MI-LD'));
    }

    public function nextPartnerReference(): string
    {
        return $this->next(config('inspireone.references.partner', 'MI-PTN'));
    }

    public function nextEventReference(): string
    {
        return $this->next(config('inspireone.references.event', 'MI-EVT'));
    }
}
