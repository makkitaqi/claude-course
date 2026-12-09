<?php

use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExerciseController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\OrderController;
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

    // الاشتراك في الدورة كاملة والدفع عبر ماي فاتورة
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout/coupon', [CheckoutController::class, 'applyCoupon'])->middleware('throttle:10,1')->name('checkout.coupon');
    Route::delete('/checkout/coupon', [CheckoutController::class, 'removeCoupon'])->name('checkout.coupon.remove');
    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:6,1')->name('checkout.store');
    Route::get('/checkout/callback', [CheckoutController::class, 'callback'])->name('checkout.callback');

    Route::get('/orders', OrderController::class)->name('orders.index');

    // التمارين: التسليم نصاً أو ملفاً، ومراجعة المدير بملاحظاته
    Route::get('/exercises/{exercise}', [ExerciseController::class, 'show'])->name('exercises.show');
    Route::post('/exercises/{exercise}/submissions', [ExerciseController::class, 'store'])->middleware('throttle:10,1')->name('exercises.submit');
    Route::get('/submissions/{submission}/file', [ExerciseController::class, 'file'])->name('submissions.file');

    Route::get('/certificate/download', [CertificateController::class, 'download'])->name('certificate.download');
});

// التحقق العام من الشهادة بالرقم التسلسلي
Route::get('/certificates/verify', [CertificateController::class, 'lookup'])->name('certificates.lookup');
Route::get('/certificates/{serial}', [CertificateController::class, 'verify'])
    ->where('serial', '[A-Za-z0-9-]+')
    ->middleware('throttle:30,1')
    ->name('certificates.verify');

// إشعارات ماي فاتورة: تُستخدم لتحديد الطلب فقط، والحالة تُقرأ من ماي فاتورة بالمفتاح السري
Route::post('/payments/myfatoorah/webhook', [CheckoutController::class, 'webhook'])
    ->middleware('throttle:60,1')
    ->name('payments.myfatoorah.webhook');
