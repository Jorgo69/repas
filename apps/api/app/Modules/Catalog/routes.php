<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mardi 29 Décembre 2026 22:05
 *
 * @ Description: Adresses du catalogue.
 */

declare(strict_types=1);

use App\Modules\Catalog\Controllers\DishController;
use App\Modules\Catalog\Controllers\TeamCatalogController;
use Illuminate\Support\Facades\Route;

Route::get('categories', [DishController::class, 'categories'])->middleware('throttle:public')->name('categories.index');
Route::prefix('my-shop')->name('my-shop.')->middleware('auth:user')->controller(DishController::class)->group(function (): void {
    Route::get('dish-templates', 'templates')->name('dish-templates.index');
    Route::post('category-proposals', 'proposeCategory')->middleware('throttle:report')->name('category-proposals.store');
    Route::get('dishes', 'index')->name('dishes.index');
    Route::post('dishes', 'store')->name('dishes.store');
    Route::patch('dishes/{id}', 'update')->whereUuid('id')->name('dishes.update');
});
Route::prefix('team')->name('team.')->middleware('auth:staff')->controller(TeamCatalogController::class)->group(function (): void {
    Route::middleware('role:catalog')->group(function (): void {
        Route::get('categories', 'categories')->name('categories.index');
        Route::post('categories', 'addCategory')->name('categories.store');
        Route::patch('categories/{id}', 'updateCategory')->whereUuid('id')->name('categories.update');
        Route::get('dish-templates', 'templates')->name('dish-templates.index');
        Route::post('dish-templates', 'addTemplate')->name('dish-templates.store');
        Route::patch('dish-templates/{id}', 'updateTemplate')->whereUuid('id')->name('dish-templates.update');
    });
    Route::get('shops/{id}/dishes', 'shopDishes')->whereUuid('id')->middleware('role:verification,support')->name('shops.dishes');
    Route::post('dishes/{id}/hide', 'hideDish')->whereUuid('id')->middleware('role:support')->name('dishes.hide');
});
