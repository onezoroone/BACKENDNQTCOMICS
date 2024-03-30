<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ComicController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GenreController;
use App\Http\Controllers\ChapterController;
/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    Route::middleware(['admin'])->group(function () {
        Route::get('checkAdmin', function () {
            return response()->json(['status' => 'success', 'message' => 'Hello Admin']);
        });
        Route::post('comics/v1/crawlComic', [ComicController::class, 'crawlComic']);
        Route::middleware('throttle:500,1')->group(function () {
            Route::post('comics/v1/crawlChapter', [ComicController::class, 'addChapters']);
        });
        Route::get('comics/getAllComics', [ComicController::class, 'getAllComics']);
        Route::post('comics/deleteComic', [ComicController::class, 'deleteComic']);
        Route::post('comics/updateComic', [ComicController::class, 'updateComic']);

    });

    Route::get('comics/v1/getComic/{slug}', [HomeController::class, 'getComic']);
    Route::get('comics/v1/getImages/{slug}/{chapter}', [HomeController::class, 'getImages']);

    Route::post('comics/v1/followComic', [HomeController::class, 'followComic']);
});

Route::get('test', [App\Http\Controllers\ComicController::class, 'test']);
// Route::get('comics/v1/getComics/{slug}', [App\Http\Controllers\ComicController::class, 'getComics']);


// Home Controller
Route::get('comics/v1/getComics', [HomeController::class, 'getComics']);
Route::get('comics/v1/search', [HomeController::class, 'search']);
Route::get('comics/v1/getFilter', [HomeController::class, 'getFilter']);

// Auth Controller
Route::post('auth/v1/login', [AuthController::class, 'login']);
Route::post('auth/v1/signup', [AuthController::class, 'signup']);

// Genre Controller
Route::get('genres/v1/getGenres', [GenreController::class, 'getGenres']);

// Chapter Controller
Route::get('chapters/v1/getChapters/{slug}', [ChapterController::class, 'getChapters']);
Route::post('comics/crawlTruyenVN/{slug}', [ComicController::class, 'crawlTruyenVN']);
