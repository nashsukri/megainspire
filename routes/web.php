<?php

use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\LocaleController;
use App\Http\Controllers\Public\PageController;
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

// Delivered in later Phase 1 steps (see TASKS.md): temporary landing pages keep navigation working.
foreach ([
    'get-a-proposal' => ['proposal', 'inquiry.create'],
    'contact-us' => ['contact', 'contact'],
    'become-a-partner' => ['partner', 'partners.create'],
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
