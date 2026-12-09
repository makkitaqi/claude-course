<?php

use App\Enums\CouponType;
use App\Enums\EntitlementSource;
use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Level;
use App\Models\Order;
use App\Models\User;
use App\Services\Checkout;
use Database\Seeders\CurriculumSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->seed(CurriculumSeeder::class);
    fakeMyFatoorahConfig();
    Http::preventStrayRequests();

    $this->course = Course::firstOrFail();
    $this->course->update(['price' => 990]);
    $this->student = User::factory()->student()->create(['phone' => '+966512345678']);
});

function startPayment(object $test, string $invoiceId = '12345'): Order
{
    $test->actingAs($test->student)->post(route('checkout.store'))
        ->assertRedirect("https://pay.mf.test/{$invoiceId}");

    return Order::latest('id')->firstOrFail();
}

/**
 * ماي فاتورة وهمية: تنشئ الفاتورة، وتعيد حالة الدفع المحددة عند الاستعلام عنها.
 */
function fakeGateway(string $invoiceId = '12345', string $status = 'Pending', float $amount = 990): void
{
    Http::fake([
        'mf.test/v2/SendPayment' => Http::response(['IsSuccess' => true, 'Message' => '', 'Data' => ['InvoiceId' => (int) $invoiceId, 'InvoiceURL' => "https://pay.mf.test/{$invoiceId}"]]),
        'mf.test/v2/GetPaymentStatus' => Http::response(myFatoorahStatus($invoiceId, $status, $amount)),
    ]);
}

it('shows the course price including VAT on the home page', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('اشتراك واحد يفتح الدورة كاملة')
        ->assertSee('<bdi dir="ltr" class="text-display font-semibold tabular-nums">990</bdi>', false)
        ->assertSee('شامل ضريبة القيمة المضافة')
        ->assertSee(route('checkout.show'), false);
});

it('asks visitors to log in before checkout', function () {
    $this->get(route('checkout.show'))->assertRedirect(route('login'));
});

it('shows the order summary with the VAT included in the price', function () {
    $this->actingAs($this->student)->get(route('checkout.show'))
        ->assertOk()
        ->assertSee($this->course->title)
        ->assertSee('منها ضريبة القيمة المضافة')
        ->assertSee('129.13')
        ->assertSee('ادفع <bdi dir="ltr">990</bdi> ر.س', false);
});

it('applies a valid coupon in any letter case', function () {
    Coupon::create(['code' => 'save20', 'type' => CouponType::Percent, 'value' => 20]);

    $this->actingAs($this->student)
        ->post(route('checkout.coupon'), ['coupon' => ' Save20 '])
        ->assertSessionHas('checkout.coupon', 'SAVE20');

    $this->actingAs($this->student)->get(route('checkout.show'))
        ->assertSee('SAVE20')
        ->assertSee('198')
        ->assertSee('ادفع <bdi dir="ltr">792</bdi> ر.س', false);
});

it('explains why a coupon is refused', function (array $attributes, string $message) {
    Coupon::create(array_merge(['code' => 'NOPE1', 'type' => CouponType::Fixed, 'value' => 50], $attributes));

    $this->actingAs($this->student)
        ->post(route('checkout.coupon'), ['coupon' => $attributes['try'] ?? 'NOPE1'])
        ->assertSessionHasErrors(['coupon' => $message]);
})->with([
    'unknown' => [['try' => 'MISSING'], 'هذا الكوبون غير صحيح.'],
    'expired' => [['expires_at' => now()->subDay()], 'انتهت صلاحية هذا الكوبون.'],
    'used up' => [['max_uses' => 2, 'used_count' => 2], 'استُخدم هذا الكوبون بالعدد المسموح.'],
]);

it('sends the student to MyFatoorah to pay and records the invoice', function () {
    fakeGateway();

    $order = startPayment($this);

    expect($order->status)->toBe(OrderStatus::Pending)
        ->and($order->gateway)->toBe('myfatoorah')
        ->and($order->gateway_ref)->toBe('12345')
        ->and($order->total)->toBe('990.00')
        ->and($order->items[0]['course_id'])->toBe($this->course->id);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://mf.test/v2/SendPayment'
        && $request->hasHeader('Authorization', 'Bearer mf-test-key')
        && $request['InvoiceValue'] == 990
        && $request['DisplayCurrencyIso'] === 'SAR'
        && $request['CustomerReference'] === (string) $order->id
        && $request['CustomerMobile'] === '512345678'
        && $request['CallBackUrl'] === route('checkout.callback'));
});

it('activates the whole course after MyFatoorah confirms the payment', function () {
    $coupon = Coupon::create(['code' => 'TEN', 'type' => CouponType::Fixed, 'value' => 90]);
    session(['checkout.coupon' => 'TEN']);
    fakeGateway('12345', 'Paid', 900);
    $order = startPayment($this);

    $this->actingAs($this->student)->get(route('checkout.callback', ['paymentId' => 'PAY-1']))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('status');

    expect($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($order->fresh()->paid_at)->not->toBeNull()
        ->and($this->student->entitlements()->count())->toBe($this->course->levels()->count())
        ->and($this->student->entitlements()->first()->source)->toBe(EntitlementSource::Purchase)
        ->and($coupon->fresh()->used_count)->toBe(1)
        ->and(app(Checkout::class)->hasAccess($this->student, $this->course))->toBeTrue();

    Http::assertSent(fn (Request $request) => $request->url() === 'https://mf.test/v2/GetPaymentStatus'
        && $request['Key'] === 'PAY-1' && $request['KeyType'] === 'PaymentId');
});

it('counts a payment only once when the student returns twice', function () {
    $coupon = Coupon::create(['code' => 'TEN', 'type' => CouponType::Fixed, 'value' => 90]);
    session(['checkout.coupon' => 'TEN']);
    fakeGateway('12345', 'Paid', 900);
    $order = startPayment($this);

    $this->actingAs($this->student)->get(route('checkout.callback', ['paymentId' => 'PAY-1']));
    $this->actingAs($this->student)->get(route('checkout.callback', ['paymentId' => 'PAY-1']));

    expect($coupon->fresh()->used_count)->toBe(1)
        ->and($this->student->entitlements()->count())->toBe($this->course->levels()->count());
});

it('refuses to activate when the paid amount differs from the order', function () {
    fakeGateway('12345', 'Paid', 1);
    $order = startPayment($this);

    $this->actingAs($this->student)->get(route('checkout.callback', ['paymentId' => 'PAY-1']));

    expect($order->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($this->student->entitlements()->count())->toBe(0);
});

it('reports a failed payment and lets the student try again', function () {
    fakeGateway('12345', 'Canceled');
    $order = startPayment($this);

    $this->actingAs($this->student)->get(route('checkout.callback', ['paymentId' => 'PAY-1']))
        ->assertRedirect(route('checkout.show'))
        ->assertSessionHasErrors(['checkout' => 'لم تكتمل عملية الدفع، ولم يُفعَّل الاشتراك. يمكنك المحاولة مرة أخرى.']);

    expect($order->fresh()->status)->toBe(OrderStatus::Failed)
        ->and($this->student->entitlements()->count())->toBe(0);
});

it('ignores a return for an invoice that belongs to another student', function () {
    fakeGateway('12345', 'Paid');
    $order = startPayment($this);
    $intruder = User::factory()->student()->create();

    $this->actingAs($intruder)->get(route('checkout.callback', ['paymentId' => 'PAY-1']))
        ->assertRedirect(route('checkout.show'));

    expect($order->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($intruder->entitlements()->count())->toBe(0);
});

it('activates at once when a coupon covers the full price', function () {
    $coupon = Coupon::create(['code' => 'GIFT', 'type' => CouponType::Percent, 'value' => 100]);
    Http::fake();

    $this->actingAs($this->student)->withSession(['checkout.coupon' => 'GIFT'])
        ->post(route('checkout.store'))
        ->assertRedirect(route('dashboard'));

    $order = Order::sole();
    expect($order->status)->toBe(OrderStatus::Paid)
        ->and($order->gateway)->toBe('coupon')
        ->and($order->total)->toBe('0.00')
        ->and($coupon->fresh()->used_count)->toBe(1)
        ->and(app(Checkout::class)->hasAccess($this->student, $this->course))->toBeTrue();

    Http::assertNothingSent();
});

it('activates a payment from the MyFatoorah notification only after checking it', function () {
    fakeGateway('777', 'Paid');
    $order = startPayment($this, '777');

    $this->postJson(route('payments.myfatoorah.webhook'), ['Event' => ['Code' => 1], 'Data' => ['Invoice' => ['Id' => 777]]])
        ->assertNoContent();

    expect($order->fresh()->status)->toBe(OrderStatus::Paid);
    Http::assertSent(fn (Request $request) => $request->url() === 'https://mf.test/v2/GetPaymentStatus'
        && $request['Key'] === '777' && $request['KeyType'] === 'InvoiceId');
});

it('does not trust a notification for an unknown invoice', function () {
    Http::fake();

    $this->postJson(route('payments.myfatoorah.webhook'), ['Data' => ['InvoiceId' => 999]])->assertNoContent();

    Http::assertNothingSent();
});

it('activates orders paid after the student closed the page', function () {
    fakeGateway('888', 'Paid');
    $order = startPayment($this, '888');
    $order->forceFill(['created_at' => now()->subMinutes(10)])->save();

    $this->artisan('payments:reconcile')->assertSuccessful();

    expect($order->fresh()->status)->toBe(OrderStatus::Paid);
});

it('fails gracefully when MyFatoorah cannot open the payment page', function () {
    Http::fake(['mf.test/v2/SendPayment' => Http::response(['IsSuccess' => false, 'Message' => 'Invalid data'], 400)]);

    $this->actingAs($this->student)->post(route('checkout.store'))
        ->assertRedirect(route('checkout.show'))
        ->assertSessionHasErrors(['checkout' => 'تعذّر فتح صفحة الدفع الآن. حاول مرة أخرى بعد قليل.']);

    expect(Order::sole()->status)->toBe(OrderStatus::Failed);
});

it('sends subscribed students straight to their dashboard', function () {
    app(Checkout::class)->grantCourse($this->student, $this->course, EntitlementSource::Manual);

    $this->actingAs($this->student)->get(route('checkout.show'))->assertRedirect(route('dashboard'));
});

it('does not sell the course before it has a price', function () {
    $this->course->update(['price' => 0]);
    Http::fake();

    $this->actingAs($this->student)->get(route('checkout.show'))->assertSee('الاشتراك يُفتح قريباً');
    $this->actingAs($this->student)->post(route('checkout.store'))->assertSessionHasErrors('checkout');

    expect(Order::count())->toBe(0);
    Http::assertNothingSent();
});

it('lists the student orders with the VAT included', function () {
    $order = app(Checkout::class)->createOrder($this->student, $this->course);
    app(Checkout::class)->markPaid($order, 'myfatoorah');

    $this->actingAs($this->student)->get(route('orders.index'))
        ->assertOk()
        ->assertSee('مدفوع')
        ->assertSee('<bdi dir="ltr">990</bdi> ر.س', false)
        ->assertSee('129.13');
});

it('gives later levels to students who already bought the course', function () {
    app(Checkout::class)->grantCourse($this->student, $this->course, EntitlementSource::Purchase);

    $level = Level::factory()->for($this->course)->create();

    expect($this->student->entitlements()->where('level_id', $level->id)->exists())->toBeTrue();
});

it('invites the student to subscribe from the dashboard and confirms once subscribed', function () {
    $this->actingAs($this->student)->get('/dashboard')
        ->assertSee('اشترك في الدورة كاملة')
        ->assertSee(route('checkout.show'), false);

    app(Checkout::class)->grantCourse($this->student, $this->course, EntitlementSource::Manual);

    $this->actingAs($this->student)->get('/dashboard')
        ->assertSee('مشترك في الدورة كاملة')
        ->assertDontSee('اشترك الآن');
});

it('lets a subscriber watch every level at once', function () {
    app(Checkout::class)->grantCourse($this->student, $this->course, EntitlementSource::Purchase);
    $lastLevelLesson = $this->course->levels()->get()->last()->lessons()->first();

    $this->actingAs($this->student)->get(route('lessons.show', $lastLevelLesson))->assertOk();
});
