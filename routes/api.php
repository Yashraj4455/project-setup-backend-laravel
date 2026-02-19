<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\v1\Admin\AuthController;

/********** Admin Routes **********/
Route::group(['middleware' => ['cors'], 'prefix' => 'v1/admin', 'as' => 'v1/admin'], function () {
    Route::post('registerUser', [AuthController::class, 'register']);
    Route::post('userLogin', [AuthController::class, 'login']);
});
