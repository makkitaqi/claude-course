<?php

namespace App\Services;

use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * بوابة الدفع ماي فاتورة (الواجهة v2): إنشاء فاتورة تُدفع في صفحة ماي فاتورة، ثم التحقق من حالتها.
 * لا تُعتمد أي بيانات قادمة من المتصفح؛ حالة الدفع تُقرأ دائماً من ماي فاتورة بالمفتاح السري.
 */
class MyFatoorah
{
    public const GATEWAY = 'myfatoorah';

    public function isConfigured(): bool
    {
        return filled(config('services.myfatoorah.api_key'));
    }

    /**
     * ينشئ فاتورة للطلب ويعيد رابط صفحة الدفع (مدى وApple Pay والبطاقات وغيرها حسب حساب التاجر).
     *
     * @return array{invoice_id: string, url: string}
     */
    public function createInvoice(Order $order, User $user, string $title, string $returnUrl): array
    {
        $data = $this->call('v2/SendPayment', [
            'CustomerName' => $user->name,
            'NotificationOption' => 'LNK',
            'InvoiceValue' => (float) $order->total,
            'DisplayCurrencyIso' => $order->currency,
            'CustomerEmail' => $user->email,
            'MobileCountryCode' => '+966',
            'CustomerMobile' => preg_replace('/^\+966/', '', (string) $user->phone),
            'CallBackUrl' => $returnUrl,
            'ErrorUrl' => $returnUrl,
            'Language' => 'AR',
            'CustomerReference' => (string) $order->id,
            'InvoiceItems' => [
                ['ItemName' => $title, 'Quantity' => 1, 'UnitPrice' => (float) $order->total],
            ],
        ]);

        if (blank($data['InvoiceId'] ?? null) || blank($data['InvoiceURL'] ?? null)) {
            throw new PaymentGatewayException('MyFatoorah did not return an invoice link.');
        }

        return ['invoice_id' => (string) $data['InvoiceId'], 'url' => $data['InvoiceURL']];
    }

    /**
     * حالة الدفع من ماي فاتورة بمعرّف الدفع (العائد مع المتصفح) أو بمعرّف الفاتورة.
     *
     * @param  'PaymentId'|'InvoiceId'  $keyType
     * @return array{invoice_id: string, status: 'paid'|'pending'|'failed', amount: float, reference: ?string}
     */
    public function paymentStatus(string $key, string $keyType = 'PaymentId'): array
    {
        $data = $this->call('v2/GetPaymentStatus', ['Key' => $key, 'KeyType' => $keyType]);

        return [
            'invoice_id' => (string) ($data['InvoiceId'] ?? ''),
            'status' => match (strtolower((string) ($data['InvoiceStatus'] ?? ''))) {
                'paid' => 'paid',
                'canceled', 'cancelled', 'expired' => 'failed',
                default => 'pending',
            },
            'amount' => (float) ($data['InvoiceValue'] ?? 0),
            'reference' => isset($data['CustomerReference']) ? (string) $data['CustomerReference'] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function call(string $endpoint, array $payload): array
    {
        if (! $this->isConfigured()) {
            throw new PaymentGatewayException('MyFatoorah API key is missing.');
        }

        /** @var Response $response */
        $response = $this->client()->post($endpoint, $payload);

        if (! $response->successful() || $response->json('IsSuccess') !== true) {
            throw new PaymentGatewayException(sprintf(
                'MyFatoorah %s failed (%s): %s',
                $endpoint,
                $response->status(),
                $response->json('Message') ?? $response->body(),
            ));
        }

        return (array) $response->json('Data', []);
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('services.myfatoorah.base_url'), '/').'/')
            ->withToken((string) config('services.myfatoorah.api_key'))
            ->acceptJson()
            ->asJson()
            ->timeout(20);
    }
}
