<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // مزوّد بث الفيديو. المفاتيح في .env فقط، والمشغّل لا يتيح التنزيل.
    'cloudflare_stream' => [
        'api_url' => env('CLOUDFLARE_STREAM_API_URL', 'https://api.cloudflare.com/client/v4'),
        'account_id' => env('CLOUDFLARE_STREAM_ACCOUNT_ID'),
        'api_token' => env('CLOUDFLARE_STREAM_API_TOKEN'),
        // الرمز في نطاق المشغّل customer-XXXX.cloudflarestream.com (يظهر في لوحة Stream)
        'customer_code' => env('CLOUDFLARE_STREAM_CUSTOMER_CODE'),
        // نطاقات يُسمح بتشغيل الفيديو منها، مفصولة بفواصل (فارغ = بلا تقييد)
        'allowed_origins' => env('CLOUDFLARE_STREAM_ALLOWED_ORIGINS'),
        'max_duration_seconds' => (int) env('CLOUDFLARE_STREAM_MAX_DURATION', 7200),
    ],

    // بوابة الدفع ماي فاتورة. رابط الاختبار افتراضياً؛ حسابات السعودية الفعلية على api-sa.myfatoorah.com
    'myfatoorah' => [
        'api_key' => env('MYFATOORAH_API_KEY'),
        'base_url' => env('MYFATOORAH_BASE_URL', 'https://apitest.myfatoorah.com'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
