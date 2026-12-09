<?php

namespace App\Services;

use App\Enums\CouponType;
use App\Enums\EntitlementSource;
use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Entitlement;
use App\Models\Level;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * الاشتراك في الدورة: التسعير (شامل الضريبة) والكوبونات وإنشاء الطلب، ثم منح الوصول بعد الدفع.
 * قرار المالك: تُباع الدورة كاملة فقط، والمشترك يشاهد كل مستوياتها فوراً بلا تدرّج.
 */
class Checkout
{
    /**
     * الدورة المعروضة للبيع (أول دورة منشورة).
     */
    public function course(): ?Course
    {
        return Course::published()->oldest()->oldest('id')->first();
    }

    public function isForSale(?Course $course): bool
    {
        return $course !== null && (float) $course->price > 0 && $course->levels()->exists();
    }

    /**
     * المشترك هو من يملك حق مشاهدة ساري لكل مستويات الدورة.
     */
    public function hasAccess(User $user, Course $course): bool
    {
        $levelIds = $course->levels()->pluck('id');

        return $levelIds->isNotEmpty() && $levelIds->diff($user->entitledLevelIds())->isEmpty();
    }

    /**
     * يتحقق من الكوبون ويعيده، أو يعيد سبب رفضه بالعربية.
     *
     * @return array{coupon: ?Coupon, error: ?string}
     */
    public function findCoupon(?string $code): array
    {
        $code = mb_strtoupper(trim((string) $code));

        if ($code === '') {
            return ['coupon' => null, 'error' => null];
        }

        $coupon = Coupon::where('code', $code)->first();

        return match (true) {
            $coupon === null => ['coupon' => null, 'error' => 'هذا الكوبون غير صحيح.'],
            $coupon->expires_at?->isPast() ?? false => ['coupon' => null, 'error' => 'انتهت صلاحية هذا الكوبون.'],
            $coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses => ['coupon' => null, 'error' => 'استُخدم هذا الكوبون بالعدد المسموح.'],
            default => ['coupon' => $coupon, 'error' => null],
        };
    }

    /**
     * السعر والخصم والإجمالي ومقدار الضريبة المضمّنة فيه.
     *
     * @return array{subtotal: float, discount: float, total: float, vat: float}
     */
    public function quote(Course $course, ?Coupon $coupon = null): array
    {
        $price = round((float) $course->price, 2);

        $discount = match ($coupon?->type) {
            CouponType::Percent => round($price * min((float) $coupon->value, 100) / 100, 2),
            CouponType::Fixed => min((float) $coupon->value, $price),
            default => 0.0,
        };

        $total = round(max($price - $discount, 0), 2);
        $rate = (float) config('platform.vat_rate', 15);

        return [
            'subtotal' => $price,
            'discount' => $discount,
            'total' => $total,
            'vat' => round($total * $rate / (100 + $rate), 2),
        ];
    }

    public function createOrder(User $user, Course $course, ?Coupon $coupon = null): Order
    {
        $quote = $this->quote($course, $coupon);

        return $user->orders()->create([
            'items' => [['course_id' => $course->id, 'title' => $course->title, 'price' => number_format($quote['subtotal'], 2, '.', '')]],
            'subtotal' => $quote['subtotal'],
            'discount' => $quote['discount'],
            'total' => $quote['total'],
            'currency' => config('platform.currency', 'SAR'),
            'coupon_id' => $coupon?->id,
            'status' => OrderStatus::Pending,
        ]);
    }

    /**
     * يسجّل الدفع ويمنح الوصول لكل مستويات الدورة. آمن عند تكراره: لا يُحتسب الطلب المدفوع مرتين.
     */
    public function markPaid(Order $order, ?string $gateway = null): bool
    {
        return DB::transaction(function () use ($order, $gateway): bool {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status === OrderStatus::Paid) {
                return false;
            }

            $order->update([
                'status' => OrderStatus::Paid,
                'paid_at' => now(),
                'gateway' => $order->gateway ?? $gateway,
            ]);

            $course = Course::find($order->items[0]['course_id'] ?? null);

            if ($course) {
                $this->grantCourse($order->user, $course, EntitlementSource::Purchase, $order);
            }

            $order->coupon?->increment('used_count');

            return true;
        });
    }

    /**
     * يطبّق حالة الدفع القادمة من ماي فاتورة على الطلب بعد التأكد أنها له وبالمبلغ نفسه.
     *
     * @param  array{invoice_id: string, status: string, amount: float, reference: ?string}  $status
     */
    public function applyGatewayStatus(Order $order, array $status): OrderStatus
    {
        $matches = $status['invoice_id'] === (string) $order->gateway_ref
            && ($status['reference'] === null || $status['reference'] === (string) $order->id);

        if (! $matches) {
            Log::warning('MyFatoorah status does not match the order.', ['order' => $order->id, 'status' => $status]);

            return $order->status;
        }

        if ($status['status'] === 'paid') {
            if (abs($status['amount'] - (float) $order->total) > 0.01) {
                Log::error('MyFatoorah paid amount differs from the order total.', ['order' => $order->id, 'status' => $status]);

                return $order->status;
            }

            $this->markPaid($order);
        } elseif ($status['status'] === 'failed' && $order->status === OrderStatus::Pending) {
            $order->update(['status' => OrderStatus::Failed]);
        }

        return $order->fresh()->status;
    }

    /**
     * يمنح الطالب الوصول لكل مستويات الدورة (بالشراء أو يدوياً من الإدارة).
     */
    public function grantCourse(User $user, Course $course, EntitlementSource $source, ?Order $order = null): void
    {
        foreach ($course->levels()->pluck('id') as $levelId) {
            Entitlement::updateOrCreate(
                ['user_id' => $user->id, 'level_id' => $levelId],
                ['source' => $source, 'order_id' => $order?->id, 'granted_at' => now(), 'expires_at' => null],
            );
        }
    }

    /**
     * المستوى الجديد يصل تلقائياً لكل من اشترك في الدورة قبل إضافته.
     */
    public function extendToNewLevel(Level $level): void
    {
        $otherLevels = Level::where('course_id', $level->course_id)->whereKeyNot($level->id)->pluck('id');

        Entitlement::query()->active()->whereIn('level_id', $otherLevels)->get()->unique('user_id')
            ->each(fn (Entitlement $entitlement) => Entitlement::firstOrCreate(
                ['user_id' => $entitlement->user_id, 'level_id' => $level->id],
                ['source' => $entitlement->source, 'order_id' => $entitlement->order_id, 'granted_at' => now()],
            ));
    }

    public function revokeCourse(User $user, Course $course): void
    {
        $user->entitlements()->whereIn('level_id', $course->levels()->pluck('id'))->delete();
    }
}
