<?php

use App\Http\Controllers\DocumentDownloadController;
use App\Http\Controllers\ExpenseReceiptController;
use App\Http\Controllers\Public\SeoController;
use App\Http\Middleware\LogOutWhenIdle;
use App\Http\Middleware\RequireTwoStepLogin;
use App\Modules\Core\Support\LocaleUrl;
use Illuminate\Support\Facades\Route;

/*
| Public website: English at /, Bahasa Melayu at /ms (same routes, see routes/public.php).
| The locale comes from the URL only, so every language version has its own indexable address.
| The InspireONE admin lives at /admin (Filament).
*/

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

Route::group(['locale' => 'en'], base_path('routes/public.php'));
Route::group(['prefix' => LocaleUrl::PREFIX, 'as' => 'ms.', 'locale' => 'ms'], base_path('routes/public.php'));

// Confidential file downloads for InspireONE staff (policy-checked + audited).
// InspireONE pages report that somebody is using them (see LogOutWhenIdle, which records it).
Route::post('/admin/still-here', fn () => response()->noContent())->middleware(['auth', LogOutWhenIdle::class])->name('staff.still-here');

Route::middleware(['auth', LogOutWhenIdle::class, RequireTwoStepLogin::class])->prefix('admin/files')->group(function () {
    Route::get('documents/{document}', [DocumentDownloadController::class, 'document'])->name('files.document');
    Route::get('partner-documents/{document}', [DocumentDownloadController::class, 'partnerDocument'])->name('files.partner-document');
    Route::get('expense-receipts/{expense}', ExpenseReceiptController::class)->name('files.expense-receipt');
});
