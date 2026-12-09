<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * مفاتيح Cloudflare Stream وهمية للاختبارات؛ لا يخرج أي طلب حقيقي لأن الاختبارات تستخدم Http::fake.
 */
function fakeStreamConfig(array $overrides = []): void
{
    config()->set('services.cloudflare_stream', array_merge([
        'api_url' => 'https://api.cloudflare.test/client/v4',
        'account_id' => 'acc123',
        'api_token' => 'test-token',
        'customer_code' => 'abc123',
        'allowed_origins' => null,
        'max_duration_seconds' => 7200,
    ], $overrides));
}
