<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ItineraryController;

// Routes d'authentification
Route::post('auth/register', [AuthController::class, 'register']);
Route::post('auth/login', [AuthController::class, 'login']);

// Routes protégées (nécessitent un token)
Route::middleware('auth:api')->group(function () {
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::post('auth/refresh', [AuthController::class, 'refresh']);
    
    // Itinéraires protégés
    Route::post('itineraries', [ItineraryController::class, 'store']);
    Route::put('itineraries/{id}', [ItineraryController::class, 'update']);
    Route::delete('itineraries/{id}', [ItineraryController::class, 'destroy']);
    
    // Favoris
    Route::post('itineraries/{id}/favorite', [ItineraryController::class, 'addToFavorites']);
    Route::delete('itineraries/{id}/favorite', [ItineraryController::class, 'removeFromFavorites']);
    Route::get('my/favorites', [ItineraryController::class, 'myFavorites']);
});

// Routes publiques des itinéraires
// Routes STATIQUES 
Route::get('itineraries', [ItineraryController::class, 'index']);
Route::get('itineraries/search', [ItineraryController::class, 'search']);
Route::get('itineraries/filter/all-with-destinations', [ItineraryController::class, 'getAllWithDestinations']);
Route::get('itineraries/filter/by-category-duration', [ItineraryController::class, 'filter']);
Route::get('itineraries/stats/popular', [ItineraryController::class, 'popular']);
Route::get('itineraries/stats/by-category', [ItineraryController::class, 'statisticsByCategory']);
Route::get('itineraries/stats/users-by-month', [ItineraryController::class, 'usersByMonth']);

//Routes DYNAMIQUES 
Route::get('itineraries/{id}', [ItineraryController::class, 'show']);