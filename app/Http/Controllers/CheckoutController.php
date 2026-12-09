<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Services\Checkout;
use App\Services\MyFatoorah;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class CheckoutController extends Controller
{
    private const COUPON_KEY = 'checkout.coupon';

    public function __construct(private readonly Checkout $checkout) {}

    /**
     * صفحة الاشتراك: الدورة وسعرها، والكوبون، وتفصيل المبلغ والضريبة المضمّنة.
     */
    public function show(Request $request): View|RedirectResponse
    {
        $course = $this->checkout->course();

        if ($course && $this->checkout->hasAccess($request->user(), $course)) {
            return redirect()->route('dashboard')->with('status', 'أنت مشترك في الدورة كاملة.');
        }

        ['coupon' => $coupon] = $this->checkout->findCoupon($request->session()->get(self::COUPON_KEY));

        return view('checkout.show', [
            'course' => $course,
            'forSale' => $this->checkout->isForSale($course),
            'coupon' => $coupon,
            'quote' => $course ? $this->checkout->quote($course, $coupon) : null,
            'stats' => $course ? [
                'levels' => $course->levels()->count(),
                'lessons' => $course->levels()->withCount('lessons')->get()->sum('lessons_count'),
            ] : null,
        ]);
    }

    public function applyCoupon(Request $request): RedirectResponse
    {
        $request->validate(['coupon' => ['required', 'string', 'max:50']], ['coupon.required' => 'اكتب رمز الكوبون.']);

        ['coupon' => $coupon, 'error' => $error] = $this->checkout->findCoupon($request->input('coupon'));

        if ($error) {
            return back()->withErrors(['coupon' => $error])->withInput();
        }

        $request->session()->put(self::COUPON_KEY, $coupon->code);

        return back()->with('status', 'طُبّق الكوبون على السعر.');
    }

    public function removeCoupon(Request $request): RedirectResponse
    {
        $request->session()->forget(self::COUPON_KEY);

        return back();
    }

    /**
     * ينشئ الطلب ويحوّل الطالب إلى صفحة الدفع في ماي فاتورة.
     * إن جعل الكوبون المبلغ صفراً يُفعَّل الاشتراك مباشرة.
     */
    public function store(Request $request, MyFatoorah $gateway): Response
    {
        $user = $request->user();
        $course = $this->checkout->course();

        if (! $this->checkout->isForSale($course)) {
            return redirect()->route('checkout.show')->withErrors(['checkout' => 'الاشتراك غير متاح حالياً.']);
        }

        if ($this->checkout->hasAccess($user, $course)) {
            return redirect()->route('dashboard')->with('status', 'أنت مشترك في الدورة كاملة.');
        }

        ['coupon' => $coupon, 'error' => $error] = $this->checkout->findCoupon($request->session()->get(self::COUPON_KEY));

        if ($error) {
            $request->session()->forget(self::COUPON_KEY);

            return redirect()->route('checkout.show')->withErrors(['coupon' => $error]);
        }

        $order = $this->checkout->createOrder($user, $course, $coupon);

        if ((float) $order->total === 0.0) {
            $this->checkout->markPaid($order, 'coupon');
            $request->session()->forget(self::COUPON_KEY);

            return redirect()->route('dashboard')->with('status', 'تم اشتراكك في الدورة كاملة. بالتوفيق في رحلتك!');
        }

        try {
            $invoice = $gateway->createInvoice($order, $user, $course->title, route('checkout.callback'));
        } catch (Throwable $e) {
            Log::error('Could not start MyFatoorah payment.', ['order' => $order->id, 'error' => $e->getMessage()]);
            $order->update(['status' => OrderStatus::Failed]);

            return redirect()->route('checkout.show')->withErrors(['checkout' => 'تعذّر فتح صفحة الدفع الآن. حاول مرة أخرى بعد قليل.']);
        }

        $order->update(['gateway' => MyFatoorah::GATEWAY, 'gateway_ref' => $invoice['invoice_id']]);

        return redirect()->away($invoice['url']);
    }

    /**
     * عودة الطالب من ماي فاتورة. الحالة تُقرأ من ماي فاتورة نفسها لا من الرابط.
     */
    public function callback(Request $request, MyFatoorah $gateway): RedirectResponse
    {
        $paymentId = (string) $request->query('paymentId', $request->query('Id', ''));

        if ($paymentId === '') {
            return redirect()->route('checkout.show');
        }

        try {
            $status = $gateway->paymentStatus($paymentId);
        } catch (PaymentGatewayException $e) {
            Log::error('Could not verify MyFatoorah payment.', ['payment' => $paymentId, 'error' => $e->getMessage()]);

            return redirect()->route('orders.index')->withErrors(['checkout' => 'لم نتمكن من التحقق من الدفع الآن. سنحدّث حالة طلبك تلقائياً خلال دقائق.']);
        }

        $order = Order::query()
            ->where('user_id', $request->user()->id)
            ->where('gateway', MyFatoorah::GATEWAY)
            ->where('gateway_ref', $status['invoice_id'])
            ->first();

        if (! $order) {
            return redirect()->route('checkout.show')->withErrors(['checkout' => 'لم نجد طلباً مرتبطاً بهذه العملية.']);
        }

        return match ($this->checkout->applyGatewayStatus($order, $status)) {
            OrderStatus::Paid => tap(redirect()->route('dashboard')->with('status', 'تم الدفع واشتراكك في الدورة كاملة. بالتوفيق في رحلتك!'),
                fn () => $request->session()->forget(self::COUPON_KEY)),
            OrderStatus::Pending => redirect()->route('orders.index')->with('status', 'دفعتك قيد التأكيد من البنك، وسنفعّل اشتراكك فور اكتمالها.'),
            default => redirect()->route('checkout.show')->withErrors(['checkout' => 'لم تكتمل عملية الدفع، ولم يُفعَّل الاشتراك. يمكنك المحاولة مرة أخرى.']),
        };
    }

    /**
     * إشعار ماي فاتورة بتغيّر حالة الدفع: نستخرج رقم الفاتورة فقط ثم نتحقق منها بالمفتاح السري،
     * فلا يكفي إشعار مزيف لتفعيل أي اشتراك.
     */
    public function webhook(Request $request, MyFatoorah $gateway): Response
    {
        $invoiceId = (string) ($request->input('Data.Invoice.Id') ?? $request->input('Data.InvoiceId') ?? '');

        $order = $invoiceId === '' ? null : Order::query()
            ->where('gateway', MyFatoorah::GATEWAY)
            ->where('gateway_ref', $invoiceId)
            ->where('status', OrderStatus::Pending)
            ->first();

        if ($order) {
            try {
                $this->checkout->applyGatewayStatus($order, $gateway->paymentStatus($invoiceId, 'InvoiceId'));
            } catch (PaymentGatewayException $e) {
                Log::warning('MyFatoorah webhook verification failed.', ['invoice' => $invoiceId, 'error' => $e->getMessage()]);
            }
        }

        return response()->noContent();
    }
}
