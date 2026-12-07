<?php

use App\Seo\Http\Controllers\FluxRssController;
use App\Seo\Http\Controllers\RobotsController;
use App\Seo\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

// Les pages du site sont servies par Statamic (routes des collections).
// Routes techniques du référencement (SPEC §9) :
Route::get('/sitemap.xml', SitemapController::class)->name('seo.sitemap');
Route::get('/robots.txt', RobotsController::class)->name('seo.robots');
Route::get('/feed', FluxRssController::class)->name('seo.flux');
