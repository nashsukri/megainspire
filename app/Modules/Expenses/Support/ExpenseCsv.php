<?php

namespace App\Modules\Expenses\Support;

use App\Modules\Expenses\Models\Expense;
use Illuminate\Database\Eloquent\Builder;

/** Expenses as CSV for Excel, Google Sheets or the accountant. */
final class ExpenseCsv
{
    private const HEADINGS = [
        'Date', 'Personal / company', 'Category', 'Paid to', 'Amount', 'Currency', 'Payment method',
        'Recorded by', 'Paid with own money', 'Paid back on', 'Receipt', 'Notes',
    ];

    /** @param resource $stream */
    public static function write($stream, Builder $query): void
    {
        fwrite($stream, "\u{FEFF}"); // Excel needs the byte order mark to read UTF-8.
        fputcsv($stream, self::HEADINGS, escape: '');

        $query->clone()->with(['company', 'user', 'paymentSource'])->reorder()->orderBy('spent_on')->orderBy('id')
            ->lazy(500)
            ->each(function (Expense $expense) use ($stream): void {
                fputcsv($stream, array_map(self::safe(...), [
                    $expense->spent_on->toDateString(),
                    $expense->ledgerName(),
                    $expense->category->getLabel(),
                    $expense->merchant,
                    $expense->amount,
                    $expense->currency,
                    $expense->paidWithLabel(),
                    $expense->user?->name,
                    $expense->paid_personally ? 'Yes' : 'No',
                    $expense->reimbursed_on?->toDateString(),
                    $expense->receipt_path ? 'Yes' : 'No',
                    $expense->notes,
                ]), escape: '');
            });
    }

    /** Text that a spreadsheet would run as a formula is prefixed with an apostrophe. */
    private static function safe(?string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', (string) $value) ? "'".$value : (string) $value;
    }
}
