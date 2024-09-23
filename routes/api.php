<?php

use App\Http\Controllers\AuthorisationController;
use App\Http\Controllers\ProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');

Route::post('login', [AuthorisationController::class, 'login']);
Route::post('signup', [AuthorisationController::class, 'signup']);
Route::post('passwordCheck', [AuthorisationController::class, 'passwordCheck']);
Route::post('changePassword', [AuthorisationController::class, 'changePassword']);
Route::post('checkAccount', [AuthorisationController::class, 'checkAccount']);

Route::post('category', [ProductController::class, 'category']);
Route::post('categoryProducts', [ProductController::class, 'categoryProducts']);
Route::post('productDetails', [ProductController::class, 'productDetails']);

