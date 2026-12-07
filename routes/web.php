<?php

use App\Http\Controllers\DocumentDownloadController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\InquiryController;
use App\Http\Controllers\Public\LocaleController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\PartnerApplicationController;
use App\Http\Controllers\Public\SolutionController;
use App\Http\Controllers\Public\UpcomingFeatureController;
use Illuminate\Support\Facades\Route;

/*
| Public website. URLs are SEO-friendly and stable; the InspireONE admin lives at /admin (Filament).
*/

Route::get('/', HomeController::class)->name('home');

Route::get('/about-us', [PageController::class, 'show'])->defaults('slug', 'about-us')->name('about');
Route::get('/event-consultancy', [PageController::class, 'show'])->defaults('slug', 'event-consultancy')->name('consultancy');
Route::get('/privacy-policy', [PageController::class, 'show'])->defaults('slug', 'privacy-policy')->name('privacy');
Route::get('/terms-and-conditions', [PageController::class, 'show'])->defaults('slug', 'terms-and-conditions')->name('terms');

Route::get('/solutions', [SolutionController::class, 'index'])->name('solutions.index');
Route::get('/solutions/{division:slug}', [SolutionController::class, 'show'])->name('solutions.show');

// Customer inquiry ("Get a Proposal") and contact form — public, no account required, rate limited.
Route::get('/get-a-proposal', [InquiryController::class, 'create'])->name('inquiry.create');
Route::post('/get-a-proposal', [InquiryController::class, 'store'])->middleware('throttle:public-forms')->name('inquiry.store');
Route::get('/get-a-proposal/thank-you', [InquiryController::class, 'thankYou'])->name('inquiry.thank-you');
Route::get('/contact-us', [ContactController::class, 'create'])->name('contact');
Route::post('/contact-us', [ContactController::class, 'store'])->middleware('throttle:public-forms')->name('contact.store');

// Partner registration ("Become a Partner") — reviewed in InspireONE before anything is public.
Route::get('/become-a-partner', [PartnerApplicationController::class, 'create'])->name('partners.create');
Route::post('/become-a-partner', [PartnerApplicationController::class, 'store'])->middleware('throttle:public-forms')->name('partners.store');
Route::get('/become-a-partner/thank-you', [PartnerApplicationController::class, 'thankYou'])->name('partners.thank-you');

// Confidential file downloads for InspireONE staff (policy-checked + audited).
Route::middleware('auth')->prefix('admin/files')->group(function () {
    Route::get('documents/{document}', [DocumentDownloadController::class, 'document'])->name('files.document');
    Route::get('partner-documents/{document}', [DocumentDownloadController::class, 'partnerDocument'])->name('files.partner-document');
});

// Delivered in later Phase 1 steps (see TASKS.md): temporary landing pages keep navigation working.
foreach ([
    'partner-network' => ['partner_network', 'partner-network'],
    'portfolio' => ['portfolio', 'portfolio.index'],
    'events' => ['events', 'events.index'],
    'client-login' => ['client_login', 'client.login'],
] as $uri => [$feature, $name]) {
    Route::get($uri, UpcomingFeatureController::class)->defaults('feature', $feature)->name($name);
}
Route::get('portfolio/{slug}', UpcomingFeatureController::class)->defaults('feature', 'portfolio')->name('portfolio.show');
Route::get('events/{slug}', UpcomingFeatureController::class)->defaults('feature', 'events')->name('events.show');

Route::post('/locale/{locale}', LocaleController::class)->name('locale.switch');
