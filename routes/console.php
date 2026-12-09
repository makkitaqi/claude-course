<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// تفعيل اشتراك من دفع ثم أغلق الصفحة قبل العودة إلى المنصة
Schedule::command('payments:reconcile')->everyFiveMinutes()->withoutOverlapping();

// نسخة احتياطية يومية لقاعدة البيانات (بتوقيت الرياض)، وتُحذف النسخ الأقدم من 14 يوماً
Schedule::command('backup:database')->dailyAt('03:10')->withoutOverlapping();
