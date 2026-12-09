<?php

use App\Enums\CouponType;
use App\Enums\EntitlementSource;
use App\Enums\OrderStatus;
use App\Enums\UserStatus;
use App\Filament\Resources\Coupons\Pages\ManageCoupons;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Students\Pages\ListStudents;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\User;
use App\Services\Checkout;
use Database\Seeders\CurriculumSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(CurriculumSeeder::class);
    fakeMyFatoorahConfig();
    Http::preventStrayRequests();
    Filament::setCurrentPanel('admin');
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin, 'admin');

    $this->course = Course::firstOrFail();
    $this->course->update(['price' => 990]);
    $this->student = User::factory()->student()->create(['name' => 'منى الحربي', 'phone' => '+966512345678']);
});

it('renders the sales pages for the admin', function (string $url) {
    $this->get($url)->assertOk();
})->with(['/admin/students', '/admin/orders', '/admin/coupons']);

it('lists students with a WhatsApp link to contact them', function () {
    Livewire::test(ListStudents::class)
        ->assertCanSeeTableRecords([$this->student])
        ->assertCanNotSeeTableRecords([$this->admin])
        ->assertSee('https://wa.me/966512345678', false)
        ->assertSee('غير مشترك');
});

it('grants and revokes course access manually', function () {
    Livewire::test(ListStudents::class)
        ->callAction(TestAction::make('grantAccess')->table($this->student));

    expect(app(Checkout::class)->hasAccess($this->student, $this->course))->toBeTrue()
        ->and($this->student->entitlements()->first()->source)->toBe(EntitlementSource::Manual);

    Livewire::test(ListStudents::class)
        ->callAction(TestAction::make('revokeAccess')->table($this->student));

    expect($this->student->entitlements()->count())->toBe(0);
});

it('suspends and reactivates a student account', function () {
    Livewire::test(ListStudents::class)->callAction(TestAction::make('suspend')->table($this->student));
    expect($this->student->fresh()->status)->toBe(UserStatus::Blocked);

    Livewire::test(ListStudents::class)->callAction(TestAction::make('activate')->table($this->student));
    expect($this->student->fresh()->status)->toBe(UserStatus::Active);
});

it('creates coupons with an uppercase code', function () {
    Livewire::test(ManageCoupons::class)
        ->callAction('create', data: ['code' => 'ramadan', 'type' => CouponType::Percent->value, 'value' => 25, 'max_uses' => 50])
        ->assertHasNoActionErrors();

    expect(Coupon::sole())
        ->code->toBe('RAMADAN')
        ->value->toBe('25.00')
        ->max_uses->toBe(50);
});

it('keeps percentage coupons at 100 percent or less', function () {
    Livewire::test(ManageCoupons::class)
        ->callAction('create', data: ['code' => 'TOO-MUCH', 'type' => CouponType::Percent->value, 'value' => 150])
        ->assertHasActionErrors(['value' => 'max']);
});

it('rechecks a pending order with MyFatoorah from the orders list', function () {
    $order = app(Checkout::class)->createOrder($this->student, $this->course);
    $order->update(['gateway' => 'myfatoorah', 'gateway_ref' => '4242']);
    Http::fake(['mf.test/v2/GetPaymentStatus' => Http::response(myFatoorahStatus('4242', 'Paid', 990, $order->id))]);

    Livewire::test(ListOrders::class)
        ->assertCanSeeTableRecords([$order])
        ->callAction(TestAction::make('recheck')->table($order))
        ->assertNotified('حالة الطلب: مدفوع');

    expect($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and(app(Checkout::class)->hasAccess($this->student, $this->course))->toBeTrue();
});

it('shows an order with the VAT it includes', function () {
    $order = app(Checkout::class)->createOrder($this->student, $this->course);

    $this->get("/admin/orders/{$order->id}")
        ->assertOk()
        ->assertSee('منها ضريبة القيمة المضافة')
        ->assertSee('129.13 ر.س')
        ->assertSee('منى الحربي');
});
