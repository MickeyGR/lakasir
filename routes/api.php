<?php

use App\Http\Controllers\Auth\RegisteredUserController;
use Illuminate\Support\Facades\Route;

Route::post('/domain/register', RegisteredUserController::class)
    ->name('api.domain.register');

Route::get('/test', function () {
    return response()->json([
        'message' => 'Success!',
    ]);
});
