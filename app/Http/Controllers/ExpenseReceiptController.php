<?php

namespace App\Http\Controllers;

use App\Modules\Expenses\Models\Expense;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Shows an expense receipt from the private disk to people who may see the expense.
 * Photos open in the page; PDFs are downloaded.
 */
class ExpenseReceiptController extends Controller
{
    public function __invoke(Expense $expense): StreamedResponse
    {
        Gate::authorize('view', $expense);

        $disk = Storage::disk(Expense::RECEIPT_DISK);
        abort_unless($expense->receipt_path && $disk->exists($expense->receipt_path), 404);

        $isPhoto = in_array($disk->mimeType($expense->receipt_path), ['image/jpeg', 'image/png', 'image/webp'], true);

        return $disk->response($expense->receipt_path, $expense->receipt_name ?? basename($expense->receipt_path), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], $isPhoto ? 'inline' : 'attachment');
    }
}
