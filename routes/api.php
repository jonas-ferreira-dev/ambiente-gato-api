<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\Admin\NotificationController;
use App\Http\Controllers\Api\Admin\PostController as AdminPostController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\Admin\ProductController as AdminProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/posts', [PostController::class, 'index']);
    Route::get('/posts/{post:slug}', [PostController::class, 'show']);

    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{product:slug}', [ProductController::class, 'show']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::put('/me/profile', [AuthController::class, 'updateProfile']);
        Route::put('/me/password', [AuthController::class, 'updatePassword']);

        Route::post('/posts/{post}/comments', [CommentController::class, 'store']);
        Route::post('/comments/{comment}/reply', [CommentController::class, 'reply']);
        Route::put('/comments/{comment}', [CommentController::class, 'update']);
        Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);

        Route::prefix('admin')
            ->middleware('admin')
            ->group(function () {
                Route::apiResource('posts', AdminPostController::class);
                Route::apiResource('products', AdminProductController::class);

                Route::get('/notifications', [NotificationController::class, 'index']);
                Route::get('/notifications/unread', [NotificationController::class, 'unread']);
                Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
                Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
            });
    });
});