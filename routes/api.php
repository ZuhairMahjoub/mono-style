<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductModerationController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

foreach (['user_id', 'category_id', 'product_id', 'parent_id', 'children_id', 'id', 'order'] as $parameter) {
    Route::pattern($parameter, '[0-9]+');
}

Route::get('/users', function (Request $request) {
    return \App\Http\Resources\UserResource::make($request->user())->resolve($request);
})->middleware('auth:sanctum');

Route::get('categories/tree', [CategoryController::class, 'getCategoryTree']);
Route::get('children/categories/{parent_id}', [CategoryController::class, 'getChildrenCategories']);
Route::get('parent/category/{children_id}', [CategoryController::class, 'getParentCategory']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('account', [UserController::class, 'getUsers']);
    Route::get('account/{user_id}', [UserController::class, 'getUser']);
    Route::put('account/{user_id}', [UserController::class, 'update']);
    Route::delete('account/{user_id}', [UserController::class, 'delete']);
    Route::post('logout', [AuthController::class, 'logout']);
});
Route::middleware(['auth:sanctum', 'checkAdmin'])->delete('account', [UserController::class, 'deleteall']);
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:registration');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::prefix('product')->middleware('auth:sanctum')->group(function () {
    Route::post('/', [ProductController::class, 'store']);
    Route::put('/{id}', [ProductController::class, 'update']);
    Route::delete('/{id}', [ProductController::class, 'delete']);
});

Route::prefix('admin/products')->middleware(['auth:sanctum', 'checkAdmin'])->group(function () {
    Route::get('/all', [ProductModerationController::class, 'adminIndex']);
    Route::get('/pending', [ProductModerationController::class, 'pending']);
    Route::post('/approve/{id}', [ProductModerationController::class, 'approve']);
    Route::post('/reject/{id}', [ProductModerationController::class, 'reject']);
});

Route::get('products', [CatalogController::class, 'index']);
Route::get('product/{product_id}', [CatalogController::class, 'showProduct']);
Route::get('products/category/{category_id}', [CatalogController::class, 'index']);

Route::prefix('/orders')->middleware('auth:sanctum')->group(function () {
    Route::post('', [OrderController::class, 'store'])->middleware('throttle:checkout');
    Route::get('/all', [OrderController::class, 'getAllOrdersInDifferentSituations']);
    Route::get('', [OrderController::class, 'index']);
    Route::put('/{order}', [OrderController::class, 'update']);
    Route::delete('/{order}', [OrderController::class, 'destroy']);
    Route::get('/{order}', [OrderController::class, 'show']);
});
