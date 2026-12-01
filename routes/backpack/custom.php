<?php

use App\Http\Controllers\Admin\CaravanCrudController;
use App\Http\Controllers\Admin\MagasinCrudController;
use App\Http\Controllers\Admin\RegistrationCrudController;
use App\Http\Controllers\Admin\RegistrationSettingsController;
use App\Http\Controllers\Admin\SpecialtyCrudController;
use Illuminate\Support\Facades\Route;

// --------------------------
// Custom Backpack Routes
// --------------------------
// This route file is loaded automatically by Backpack\Base.
// Routes you generate using Backpack\Generators will be placed here.

Route::group([
    'prefix'     => config('backpack.base.route_prefix', 'admin'),
    'middleware' => array_merge(
        (array) config('backpack.base.web_middleware', 'web'),
        (array) config('backpack.base.middleware_key', 'admin')
    ),
    'namespace'  => 'App\Http\Controllers\Admin',
], function () { // custom admin routes
    Route::crud('magasin', 'MagasinCrudController');
    Route::crud('contact', 'ContactCrudController');
    Route::crud('section', 'SectionCrudController');
    Route::crud('publication', 'PublicationCrudController');
    Route::post('shop-update', [MagasinCrudController::class, 'updateShop'])->name('shop.update');
    Route::post('registration/{id}/status', [RegistrationCrudController::class, 'setStatus']);
    Route::get('registration/{id}/file/{field}', [RegistrationCrudController::class, 'file']);
    Route::get('registration-export', [RegistrationCrudController::class, 'export'])->name('registration.export');
    Route::post('specialty/{id}/toggle', [SpecialtyCrudController::class, 'toggle']);
    Route::get('registration-settings', [RegistrationSettingsController::class, 'edit'])->name('registration-settings.edit');
    Route::post('registration-settings', [RegistrationSettingsController::class, 'update'])->name('registration-settings.update');
    Route::post('registration-settings/toggle', [RegistrationSettingsController::class, 'toggle'])->name('registration-settings.toggle');
    Route::get('accept-caravan-student/{id}', [CaravanCrudController::class, 'acceptStudent']);
    Route::get('refuse-caravan-student/{id}', [CaravanCrudController::class, 'refuseStudent']);
    Route::get('switch-caravan-category1/{id}', [CaravanCrudController::class, 'switchCategory1']);
    Route::get('switch-caravan-category2/{id}', [CaravanCrudController::class, 'switchCategory2']);
    Route::get('switch-caravan-category3/{id}', [CaravanCrudController::class, 'switchCategory3']);
    Route::crud('user', 'UserCrudController');
    Route::crud('registration', 'RegistrationCrudController');
    Route::crud('specialty', 'SpecialtyCrudController');
    Route::crud('caravan', 'CaravanCrudController');
}); // this should be the absolute last line of this file
