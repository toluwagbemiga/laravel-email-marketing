<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CampaignController;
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

// Protected API routes
Route::middleware('auth:sanctum')->group(function () {
    
    // Campaign routes
    Route::apiResource('campaigns', CampaignController::class);
    Route::get('campaigns/{campaign}/stats', [CampaignController::class, 'stats']);
    
    // TODO: Add more resource routes
    // Route::apiResource('subscribers', SubscriberController::class);
    // Route::apiResource('lists', MailingListController::class);
    // Route::apiResource('templates', TemplateController::class);
    
});