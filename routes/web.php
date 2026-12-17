<?php

use Illuminate\Support\Facades\Route;
use Zoker\FilamentStaticPages\Http\Controllers\PageController;
use Zoker\FilamentStaticPages\Models\Page;

Route::middleware(['web'])->group(function () {
    $allowedUrls = Page::getAllowedUrls();
    // The home page has no url: in whereIn() it compiles to an empty requirement, which fails every request reaching {page}.
    $pageUrls = array_values(array_filter($allowedUrls, fn (?string $url): bool => filled($url)));

    Route::multisite(function () use ($allowedUrls, $pageUrls) {
        if (in_array(null, $allowedUrls)) {
            Route::get('/', PageController::class)->name('index');
        }

        if (filled($pageUrls)) {
            Route::middleware(config('fsp.middlewares'))
                ->prefix(config('fsp.route_prefix'))
                ->name('fsp.')
                ->group(function () use ($pageUrls) {
                    Route::get('{page}', PageController::class)
                        ->name('page')
                        ->whereIn('page', $pageUrls);
                });
        }
    });
});
