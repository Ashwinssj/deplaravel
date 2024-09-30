<?php

use App\Http\Controllers\AdoptionController;
use App\Http\Controllers\AuthorisationController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FilterController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SupportController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthorisationController::class, 'login']);
Route::post('register', [AuthorisationController::class, 'signup']);
Route::post('passwordCheck', [AuthorisationController::class, 'passwordCheck']);
Route::post('changePassword', [AuthorisationController::class, 'changePassword']);
Route::post('checkAccount', [AuthorisationController::class, 'checkAccount']);

Route::post('getsupport', [SupportController::class, 'getSupport']);
Route::post('getsupportPage', [SupportController::class, 'getSupportPage']);

Route::post('category', [CategoryController::class, 'category']);
Route::post('categoryProducts', [CategoryController::class, 'categoryProducts']);

Route::post('productDetails', [ProductController::class, 'productDetails']);
Route::post('allpetcateg', [ProductController::class, 'allPetCateg']);

Route::post('filter', [FilterController::class, 'filter']);
Route::post('dashboard', [DashboardController::class, 'dashboard']);
Route::post('cartProducts', [CartController::class, 'cartProducts']);
<<<<<<< HEAD
=======
Route::post('addcart', [CartController::class, 'addcart']);
Route::post('deletecartitem', [CartController::class, 'deleteCartItem']);

Route::post('adoptioninterest', [AdoptionController::class, 'adoptionInterest']);
Route::post('listadoption', [AdoptionController::class, 'listAdoption']);
Route::post('listMyAdoption', [AdoptionController::class, 'listMyAdoption']);
Route::post('addpetadoption', [AdoptionController::class, 'addPetAdoption']);
Route::post('petadoptiondetails', [AdoptionController::class, 'petAdoptionDetails']);
Route::post('updatepetadoption', [AdoptionController::class, 'updatePetAdoption']);
Route::delete('deleteadoptpet', [AdoptionController::class, 'deleteAdoptPet']);
Route::post('updatepetadoptionImage', [AdoptionController::class, 'updatePetAdoptionImage']);
>>>>>>> mine
