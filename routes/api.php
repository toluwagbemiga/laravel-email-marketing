<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CampaignController;
use App\Http\Controllers\Api\SubscriberController;
use App\Http\Controllers\Api\MailingListController;
use App\Http\Controllers\Api\TemplateController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Authentication routes
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('user', [AuthController::class, 'user']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

// Public template routes
Route::get('templates/public', [TemplateController::class, 'public']);

// Protected API routes
Route::middleware('auth:sanctum')->group(function () {
    
    // Campaign routes
    Route::apiResource('campaigns', CampaignController::class);
    Route::post('campaigns/{campaign}/send', [CampaignController::class, 'send']);
    Route::get('campaigns/{campaign}/stats', [CampaignController::class, 'stats']);
    
    // Subscriber routes
    Route::apiResource('subscribers', SubscriberController::class);
    Route::post('subscribers/import', [SubscriberController::class, 'import']);
    Route::post('subscribers/{subscriber}/unsubscribe', [SubscriberController::class, 'unsubscribe']);
    
    // Mailing List routes
    Route::apiResource('lists', MailingListController::class);
    Route::post('lists/{mailingList}/subscribers', [MailingListController::class, 'addSubscribers']);
    Route::delete('lists/{mailingList}/subscribers/{subscriber}', [MailingListController::class, 'removeSubscriber']);
    Route::get('lists/{mailingList}/subscribers', [MailingListController::class, 'subscribers']);
    
    // Template routes
    Route::apiResource('templates', TemplateController::class);
    
});