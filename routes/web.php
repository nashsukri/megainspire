<?php

use App\Http\Controllers\DocumentDownloadController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\EventController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\InquiryController;
use App\Http\Controllers\Public\LocaleController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\PartnerApplicationController;
use App\Http\Controllers\Public\PartnerNetworkController;
use App\Http\Controllers\Public\PortfolioController;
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
Route::get('/pages/{slug}', [PageController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('pages.show');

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

// Portfolio, events (BCL.my handles registration externally) and the public partner network.
Route::get('/portfolio', [PortfolioController::class, 'index'])->name('portfolio.index');
Route::get('/portfolio/{slug}', [PortfolioController::class, 'show'])->name('portfolio.show');
Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/past', [EventController::class, 'past'])->name('events.past');
Route::get('/events/{slug}', [EventController::class, 'show'])->name('events.show');
Route::get('/partner-network', PartnerNetworkController::class)->name('partner-network');

// Customer portal arrives in a later phase; the link keeps working with direct contact options.
Route::get('/client-login', UpcomingFeatureController::class)->defaults('feature', 'client_login')->name('client.login');

Route::post('/locale/{locale}', LocaleController::class)->name('locale.switch');
