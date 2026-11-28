<?php

use App\Http\Controllers\MarkdownController;
use Illuminate\Support\Facades\Route;

// Sitemap voor zoekmachines met alle gepubliceerde pagina's en diensten.
Route::statamic('sitemap.xml', 'sitemap', [
    'layout' => null,
    'content_type' => 'application/xml',
]);

// Wegwijzer voor AI-systemen en Markdown-versies van de pagina's (zie MarkdownController).
Route::get('llms.txt', [MarkdownController::class, 'llms']);
Route::get('sitemap.md', [MarkdownController::class, 'sitemap']);
Route::get('{pad}.md', [MarkdownController::class, 'pagina'])->where('pad', '[a-z0-9\-/]+');
