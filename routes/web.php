<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ScrapeController;
use App\Http\Controllers\ChatController;

Route::get('/', function () {
    return view('index'); // Chat page for all users
});

Route::get('/scraper', function () {
    return view('admin'); // Scraper page accessible to all
});

Route::post('/scrape', [ScrapeController::class, 'scrapePage']);
Route::post('/ask', [ChatController::class, 'askQuestion']);
Route::post('/clear-chat', [ChatController::class, 'clearChat']);
