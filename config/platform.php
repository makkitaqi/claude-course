<?php

return [

    /*
    | إعدادات المنصة التعليمية. القيم الحساسة تُقرأ من .env فقط.
    */

    'currency' => 'SAR',

    // نسبة إكمال المستوى (٪) المطلوبة لفتح المستوى التالي، ما لم يحدد المستوى نسبة خاصة به.
    'unlock_threshold' => (int) env('PLATFORM_UNLOCK_THRESHOLD', 80),

    // حساب المدير الأول الذي ينشئه AdminUserSeeder.
    'admin' => [
        'name' => env('ADMIN_NAME'),
        'email' => env('ADMIN_EMAIL'),
        'phone' => env('ADMIN_PHONE'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
