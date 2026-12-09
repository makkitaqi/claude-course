<?php

use Illuminate\Support\Facades\Route;

it('renders an Arabic maintenance page that needs no built assets', function () {
    // deploy.sh يرسمها مسبقاً بـ artisan down --render، وملفات public/build تُستبدل أثناء النشر
    $html = view('errors.503')->render();

    expect($html)
        ->toContain('dir="rtl"')
        ->toContain('نحدّث المنصة الآن')
        ->toContain('aria-label="ذكاء"')
        ->not->toContain('/build/');
});

it('uses the maintenance page for 503 responses', function () {
    Route::get('/_unavailable', fn () => abort(503));

    $this->get('/_unavailable')
        ->assertStatus(503)
        ->assertSee('نحدّث المنصة الآن');
});
