<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Api;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public pages
|--------------------------------------------------------------------------
*/
Route::controller(SiteController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/ads', 'listings')->name('ads');
    Route::get('/ad/{ref}', 'listing')->name('ad')->where('ref', '[A-Za-z0-9]+');
    Route::get('/map', 'map')->name('map');
    Route::get('/packages', 'packages')->name('packages');
    Route::get('/contact', 'contact')->name('contact');
    Route::get('/districts', 'districts')->name('districts');
    Route::get('/my-ads', fn () => app(SiteController::class)->simple('my-ads'))->middleware('auth')->name('my-ads');
    Route::get('/my-ads/{ref}/edit', 'editAd')->middleware('auth')->name('my-ads.edit')->where('ref', '[A-Za-z0-9]+');
    // posting needs an account: guests go to Log in / Register first, then come back here
    Route::get('/post-ad', fn () => app(SiteController::class)->simple('post-ad'))->middleware('auth')->name('post-ad');
    foreach ([
        'how-it-works' => 'how-it-works', 'about' => 'about',
        'saved' => 'saved', 'login' => 'login', 'legal' => 'legal',
    ] as $uri => $view) {
        Route::get("/{$uri}", fn () => app(SiteController::class)->simple($view))->name($uri);
    }
});

// search engines
// Trilink agents: their own registration, login and dashboard (separate from the website user login)
Route::prefix('agent')->name('agent.')->controller(\App\Http\Controllers\AgentController::class)->group(function () {
    Route::get('register', 'registerForm')->name('register');
    Route::post('register', 'register')->middleware('throttle:forms')->name('register.store');
    Route::get('login', 'loginForm')->name('login');
    Route::post('login', 'login')->middleware('throttle:agent-login')->name('login.store');
    Route::post('logout', 'logout')->name('logout');
    Route::middleware('auth:agent')->group(function () {
        Route::get('/', 'dashboard')->name('dashboard');
        Route::get('my-details', 'profile')->name('profile');
        Route::put('my-details', 'updateProfile')->name('profile.update');
        Route::get('post-ad', 'postAd')->name('post-ad');
        Route::get('documents/{doc}', 'document')->name('document')->whereIn('doc', array_keys(\App\Models\Agent::DOCUMENTS));
        Route::get('ads/{ref}/edit', 'editAd')->name('ads.edit')->where('ref', '[A-Za-z0-9]+');
        Route::post('ads/{ref}/upgrade', 'upgradeAd')->middleware('throttle:forms')->name('ads.upgrade')->where('ref', '[A-Za-z0-9]+');
    });
});
Route::post('api/agent/listings', [Api\ListingController::class, 'storeForAgent'])->middleware(['auth:agent', 'throttle:agent-post'])->name('api.agent.listings');
Route::post('api/agent/listings/{ref}/edit', [\App\Http\Controllers\AgentController::class, 'updateAd'])->middleware(['auth:agent', 'throttle:forms'])->name('api.agent.listings.edit')->where('ref', '[A-Za-z0-9]+');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/llms.txt', [SeoController::class, 'llms'])->name('llms');

// old static-site addresses keep working
foreach ([
    'index' => '/', 'listings' => '/ads', 'districts' => '/districts', 'map' => '/map', 'packages' => '/packages',
    'post-ad' => '/post-ad', 'how-it-works' => '/how-it-works', 'about' => '/about', 'contact' => '/contact',
    'wishlist' => '/saved', 'login' => '/login', 'legal' => '/legal',
] as $old => $new) {
    Route::get("/{$old}.html", fn () => redirect($new . (request()->getQueryString() ? '?' . request()->getQueryString() : ''), 301));
}
Route::get('/listing.html', fn () => redirect('/ad/' . request('id'), 301));

/*
|--------------------------------------------------------------------------
| JSON API used by the site's JavaScript (same origin: session + CSRF)
|--------------------------------------------------------------------------
*/
Route::prefix('api')->name('api.')->group(function () {
    Route::get('listings', [Api\ListingController::class, 'index'])->name('listings');
    Route::get('listings/by-refs', [Api\ListingController::class, 'byRefs'])->name('listings.refs');
    Route::post('listings', [Api\ListingController::class, 'store'])->middleware(['auth', 'throttle:post-ad'])->name('listings.store');
    Route::post('listings/{ref}/inquiries', [Api\ListingController::class, 'inquiry'])->middleware('throttle:forms')->name('inquiries.store');
    Route::post('contact', [Api\ContactController::class, 'store'])->middleware('throttle:forms')->name('contact');

    Route::post('auth/otp', [Api\AuthController::class, 'requestCode'])->middleware('throttle:otp')->name('auth.otp');
    Route::post('auth/verify', [Api\AuthController::class, 'verify'])->middleware('throttle:forms')->name('auth.verify');
    Route::get('auth/me', [Api\AuthController::class, 'show'])->name('auth.me');
    Route::post('auth/logout', [Api\AuthController::class, 'logout'])->name('auth.logout');

    Route::middleware('auth')->group(function () {
        Route::get('saved', [Api\AccountController::class, 'saved'])->name('saved');
        Route::post('saved/{ref}', [Api\AccountController::class, 'toggleSaved'])->name('saved.toggle');
        Route::get('my/listings', [Api\AccountController::class, 'myListings'])->name('my.listings');
        Route::post('broker/subscribe', [Api\BrokerController::class, 'subscribe'])->middleware('throttle:forms')->name('broker.subscribe');
        Route::post('my/listings/{ref}/edit', [Api\AccountController::class, 'update'])->middleware('throttle:forms')->name('my.update');
        Route::post('my/listings/{ref}/sold', [Api\AccountController::class, 'markSold'])->name('my.sold');
        Route::post('my/listings/{ref}/upgrade', [Api\AccountController::class, 'upgrade'])->middleware('throttle:forms')->name('my.upgrade');
        Route::delete('my/listings/{ref}', [Api\AccountController::class, 'destroy'])->name('my.destroy');
        Route::get('my/inquiries', [Api\AccountController::class, 'inquiries'])->name('my.inquiries');

        // bidding (Premium ads): buyers need an account so both sides can follow the negotiation
        Route::post('listings/{ref}/offers', [Api\OfferController::class, 'store'])->middleware('throttle:forms')->name('offers.store');
        Route::get('listings/{ref}/my-offer', [Api\OfferController::class, 'mine'])->name('offers.mine');
        Route::get('my/offers', [Api\OfferController::class, 'index'])->name('my.offers');
        Route::get('my/offers/count', [Api\OfferController::class, 'count'])->name('my.offers.count');
        Route::post('my/offers/{id}/seller', [Api\OfferController::class, 'seller'])->middleware('throttle:forms')->whereNumber('id')->name('my.offers.seller');
        Route::post('my/offers/{id}/buyer', [Api\OfferController::class, 'buyer'])->middleware('throttle:forms')->whereNumber('id')->name('my.offers.buyer');
        Route::post('my/listings/{ref}/reserve', [Api\OfferController::class, 'reserve'])->name('my.reserve');
    });
});

/*
|--------------------------------------------------------------------------
| Admin panel
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'form'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'login'])->middleware('throttle:admin-login');
    Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
    Route::get('forgot-password', [Admin\PasswordController::class, 'requestForm'])->name('password.request');
    Route::post('forgot-password', [Admin\PasswordController::class, 'sendLink'])->middleware('throttle:forms')->name('password.email');
    Route::get('reset-password/{token}', [Admin\PasswordController::class, 'resetForm'])->name('password.reset');
    Route::post('reset-password', [Admin\PasswordController::class, 'reset'])->middleware('throttle:forms')->name('password.update');

    Route::middleware('admin')->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('account', [Admin\AuthController::class, 'account'])->name('account');
        Route::put('account', [Admin\AuthController::class, 'updateAccount'])->name('account.update');

        Route::get('listings', [Admin\ListingController::class, 'index'])->name('listings.index');
        Route::get('listings/{listing}', [Admin\ListingController::class, 'show'])->name('listings.show');
        Route::put('listings/{listing}', [Admin\ListingController::class, 'update'])->name('listings.update');
        Route::post('listings/{listing}/approve', [Admin\ListingController::class, 'approve'])->name('listings.approve');
        Route::post('listings/{listing}/reject', [Admin\ListingController::class, 'reject'])->name('listings.reject');
        Route::post('listings/{listing}/status', [Admin\ListingController::class, 'status'])->name('listings.status');
        Route::post('listings/{listing}/verify', [Admin\ListingController::class, 'verify'])->name('listings.verify');
        Route::delete('listings/{listing}', [Admin\ListingController::class, 'destroy'])->name('listings.destroy');
        Route::delete('listings/{listing}/photos/{photo}', [Admin\ListingController::class, 'destroyPhoto'])->name('listings.photos.destroy');

        Route::get('payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
        Route::post('payments/{payment}/paid', [Admin\PaymentController::class, 'markPaid'])->name('payments.paid');
        Route::post('payments/{payment}/cancel', [Admin\PaymentController::class, 'cancel'])->name('payments.cancel');

        Route::get('brokers', [Admin\BrokerController::class, 'index'])->name('brokers.index');
        Route::post('brokers/packages', [Admin\BrokerController::class, 'storePackage'])->name('brokers.packages.store');
        Route::put('brokers/packages/{package}', [Admin\BrokerController::class, 'updatePackage'])->name('brokers.packages.update');
        Route::delete('brokers/packages/{package}', [Admin\BrokerController::class, 'destroyPackage'])->name('brokers.packages.destroy');
        Route::post('brokers/orders/{sub}/paid', [Admin\BrokerController::class, 'activate'])->name('brokers.activate');
        Route::post('brokers/orders/{sub}/cancel', [Admin\BrokerController::class, 'cancel'])->name('brokers.cancel');

        Route::get('agents', [Admin\AgentController::class, 'index'])->name('agents.index');
        Route::get('agents/{agent}', [Admin\AgentController::class, 'show'])->name('agents.show')->whereNumber('agent');
        Route::post('agents/{agent}/approve', [Admin\AgentController::class, 'approve'])->name('agents.approve')->whereNumber('agent');
        Route::post('agents/{agent}/reject', [Admin\AgentController::class, 'reject'])->name('agents.reject')->whereNumber('agent');
        Route::get('agents/export', [Admin\AgentController::class, 'export'])->name('agents.export');
        Route::put('agents/commission', [Admin\AgentController::class, 'commission'])->name('agents.commission');
        Route::put('agents/{agent}', [Admin\AgentController::class, 'update'])->name('agents.update')->whereNumber('agent');
        Route::delete('agents/{agent}', [Admin\AgentController::class, 'destroy'])->name('agents.destroy')->whereNumber('agent');
        Route::get('agents/{agent}/documents/{doc}', [Admin\AgentController::class, 'document'])->name('agents.document')->whereNumber('agent')->whereIn('doc', array_keys(\App\Models\Agent::DOCUMENTS));

        Route::get('users', [Admin\UserController::class, 'index'])->name('users.index');
        Route::put('users/{user}', [Admin\UserController::class, 'update'])->name('users.update');
        Route::delete('users/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');

        Route::get('messages', [Admin\MessageController::class, 'index'])->name('messages.index');
        Route::post('messages/{message}/handled', [Admin\MessageController::class, 'handled'])->name('messages.handled');

        Route::get('settings', [Admin\SettingsController::class, 'edit'])->name('settings');
        Route::put('settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
        Route::put('plans/{plan}', [Admin\SettingsController::class, 'updatePlan'])->name('plans.update');
        Route::put('categories/{category}', [Admin\SettingsController::class, 'updateCategory'])->name('categories.update');

        Route::get('sms-log', [Admin\SettingsController::class, 'smsLog'])->name('sms');
    });
});

/* One-time installer for hosts without SSH (disabled unless INSTALL_TOKEN is set in .env).
   It runs before the database exists, so it must not use sessions, CSRF or the database cache. */
Route::get('install', InstallController::class)->name('install')->withoutMiddleware([
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
]);
