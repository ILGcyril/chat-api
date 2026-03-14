<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\RoomController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    //auth routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    
    //room routes
    Route::get('/rooms', [RoomController::class, 'index']);
    Route::get('/rooms/getMyRooms', [RoomController::class, 'getMyRooms']);
    Route::post('/rooms/{room}/join', [RoomController::class, 'join']);
    Route::post('/rooms/{room}/leave', [RoomController::class, 'leave']);
    Route::get('/rooms/{room}', [RoomController::class, 'show']);
    Route::apiResource('rooms', RoomController::class);

    //message routes
    Route::get('/rooms/{room}/messages', [MessageController::class, 'index']);
    Route::post('/rooms/{room}/messages', [MessageController::class, 'store']);
    Route::delete('/messages/{message}', [MessageController::class, 'destroy']);
    Route::patch('/messages/{message}', [MessageController::class, 'update']);

    Route::post('/rooms/{room}/read', [MessageController::class, 'markAsRead']);
    Route::get('/rooms/{room}/unreadMessagesCount', [MessageController::class, 'unreadMessagesCount']);
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);