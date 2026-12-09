<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LessonController;
use Illuminate\Support\Facades\Route;

// مسارات الدخول والتسجيل والاستعادة والتفعيل يسجّلها Laravel Fortify.

Route::get('/', HomeController::class)->name('home');

// الدرس التعريفي مفتوح للزوار، وبقية الدروس تتحقق من الدخول والاشتراك داخل المتحكم
Route::get('/lessons/{lesson}', [LessonController::class, 'show'])->name('lessons.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::post('/lessons/{lesson}/progress', [LessonController::class, 'progress'])
        ->middleware('throttle:120,1')
        ->name('lessons.progress');
    Route::post('/lessons/{lesson}/complete', [LessonController::class, 'complete'])->name('lessons.complete');
});
