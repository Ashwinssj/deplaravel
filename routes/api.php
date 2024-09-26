<?php

use App\Http\Controllers\AuthorisationController;
use App\Http\Controllers\CategoryController;
use Illuminate\Http\Request;
use App\Http\Controllers\SupportController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthorisationController::class, 'login']);
Route::post('signup', [AuthorisationController::class, 'signup']);
Route::post('passwordCheck', [AuthorisationController::class, 'passwordCheck']);
Route::post('changePassword', [AuthorisationController::class, 'changePassword']);
Route::post('checkAccount', [AuthorisationController::class, 'checkAccount']);

Route::post('getsupport', [SupportController::class, 'getSupport']);
Route::post('getsupportPage', [SupportController::class, 'getSupportPage']);

Route::post('category', [CategoryController::class, 'category']);
Route::post('categoryProducts', [CategoryController::class, 'categoryProducts']);