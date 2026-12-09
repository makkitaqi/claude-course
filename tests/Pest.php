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

/**
 * مفاتيح ماي فاتورة وهمية للاختبارات؛ الطلبات كلها تمر عبر Http::fake.
 */
function fakeMyFatoorahConfig(): void
{
    config()->set('services.myfatoorah', ['api_key' => 'mf-test-key', 'base_url' => 'https://mf.test']);
}

/**
 * @return array<string, mixed>
 */
function myFatoorahStatus(string $invoiceId, string $status, float $amount, ?int $orderId = null): array
{
    return ['IsSuccess' => true, 'Message' => '', 'Data' => [
        'InvoiceId' => (int) $invoiceId,
        'InvoiceStatus' => $status,
        'InvoiceValue' => $amount,
        'CustomerReference' => $orderId === null ? null : (string) $orderId,
    ]];
}
