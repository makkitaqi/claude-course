<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Services\Checkout;
use App\Services\MyFatoorah;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * يراجع الطلبات المعلّقة لدى ماي فاتورة، فيفعّل اشتراك من دفع ثم أغلق الصفحة قبل العودة إلى المنصة.
 */
#[Signature('payments:reconcile')]
#[Description('Check pending MyFatoorah orders and activate paid ones')]
class ReconcilePayments extends Command
{
    public function handle(Checkout $checkout, MyFatoorah $gateway): int
    {
        if (! $gateway->isConfigured()) {
            return self::SUCCESS;
        }

        $orders = Order::query()
            ->where('gateway', MyFatoorah::GATEWAY)
            ->where('status', OrderStatus::Pending)
            ->whereNotNull('gateway_ref')
            ->whereBetween('created_at', [now()->subDays(2), now()->subMinute()])
            ->get();

        foreach ($orders as $order) {
            try {
                $result = $checkout->applyGatewayStatus($order, $gateway->paymentStatus($order->gateway_ref, 'InvoiceId'));
                $this->line("#{$order->id}: {$result->value}");
            } catch (PaymentGatewayException $e) {
                $this->warn("#{$order->id}: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }
}
