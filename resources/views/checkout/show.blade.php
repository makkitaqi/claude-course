@php
    use App\Support\Arabic;
    use App\Support\Money;
    $vatRate = rtrim(rtrim(number_format((float) config('platform.vat_rate', 15), 2), '0'), '.');
@endphp
<x-layouts.app title="الاشتراك في الدورة">
    <div>
        <div class="animate-enter">
            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-secondary text-stone-500 transition-colors hover:text-brand-700">
                <x-heroicon-m-arrow-right class="size-4" aria-hidden="true" />
                لوحة التعلم
            </a>
            <h1 class="mt-3 text-heading font-semibold text-ink sm:text-title">الاشتراك في الدورة كاملة</h1>
            <p class="mt-2 text-lead text-stone-600">اشتراك واحد يفتح لك كل المستويات فور الدفع.</p>
        </div>

        @error('checkout')
            <x-alert tone="error" class="mt-6">{{ $message }}</x-alert>
        @enderror

        @if (! $forSale)
            <section class="mt-8 rounded-3xl border border-stone-900/10 bg-white p-8 text-center">
                <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><x-heroicon-o-clock class="size-7" aria-hidden="true" /></span>
                <h2 class="mt-4 text-subheading font-semibold text-ink">الاشتراك يُفتح قريباً</h2>
                <p class="mt-2 text-body text-stone-600">لم يُحدد سعر الدورة بعد. شاهد الدرس التعريفي الآن، وسنعلن الاشتراك قريباً.</p>
                <x-ui.button :href="route('dashboard')" variant="secondary" class="mt-6">العودة إلى لوحة التعلم</x-ui.button>
            </section>
        @else
            <div class="mt-8 grid items-start gap-6 lg:grid-cols-[1fr_24rem]">
                {{-- ===== ما يشمله الاشتراك ===== --}}
                <section class="overflow-hidden rounded-3xl border border-stone-900/10 bg-white animate-enter [animation-delay:80ms]" aria-labelledby="course-title">
                    <div class="relative isolate overflow-hidden bg-ink px-6 py-7 text-white sm:px-8">
                        <div data-motion="decorative" class="pointer-events-none absolute -left-16 -top-24 -z-10 size-72 rounded-full bg-brand-600/40 blur-3xl animate-drift" aria-hidden="true"></div>
                        <p class="text-secondary text-brand-300">الدورة</p>
                        <h2 id="course-title" class="mt-1 text-balance text-subheading font-semibold">{{ $course->title }}</h2>
                    </div>
                    <ul class="space-y-4 p-6 text-body text-stone-700 sm:p-8">
                        @foreach ([
                            ['heroicon-o-square-3-stack-3d', Arabic::levels($stats['levels']).' و'.Arabic::lessons($stats['lessons']).'، تفتح كلها فور الدفع'],
                            ['heroicon-o-pencil-square', 'تمرين في كل وحدة يراجعه فريق الدورة بملاحظاته'],
                            ['heroicon-o-video-camera', 'جلسات مباشرة للأسئلة والتطبيق'],
                            ['heroicon-o-academic-cap', 'شهادة إتمام لكل مستوى برقم تسلسلي'],
                            ['heroicon-o-device-phone-mobile', 'تشاهد من الحاسب أو الجوال وتكمل من حيث توقفت'],
                        ] as [$icon, $text])
                            <li class="flex items-start gap-3">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                                    <x-dynamic-component :component="$icon" class="size-5" aria-hidden="true" />
                                </span>
                                <span class="pt-1.5">{{ $text }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>

                {{-- ===== ملخص المبلغ ===== --}}
                <section class="rounded-3xl border border-stone-900/10 bg-white p-6 animate-enter [animation-delay:160ms] max-lg:order-first lg:sticky lg:top-24 sm:p-7" aria-labelledby="summary-title">
                    <h2 id="summary-title" class="text-body font-semibold text-ink">ملخص الطلب</h2>

                    <dl class="mt-5 space-y-3 text-secondary">
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-stone-600">سعر الدورة</dt>
                            <dd class="text-ink tabular-nums"><bdi dir="ltr">{{ Money::format($quote['subtotal']) }}</bdi> ر.س</dd>
                        </div>
                        @if ($coupon)
                            <div class="flex items-center justify-between gap-4">
                                <dt class="flex items-center gap-2 text-stone-600">
                                    خصم الكوبون
                                    <span class="rounded-md bg-emerald-50 px-2 py-0.5 text-meta font-medium text-emerald-800" dir="ltr">{{ $coupon->code }}</span>
                                </dt>
                                <dd class="text-emerald-700 tabular-nums"><bdi dir="ltr">−{{ Money::format($quote['discount']) }}</bdi> ر.س</dd>
                            </div>
                        @endif
                        <div class="flex items-center justify-between gap-4 border-t border-stone-100 pt-3">
                            <dt class="text-body font-semibold text-ink">الإجمالي</dt>
                            <dd class="text-subheading font-semibold text-ink tabular-nums"><bdi dir="ltr">{{ Money::format($quote['total']) }}</bdi> ر.س</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 text-meta text-stone-500">
                            <dt>منها ضريبة القيمة المضافة (<bdi dir="ltr">{{ $vatRate }}</bdi>٪)</dt>
                            <dd class="tabular-nums"><bdi dir="ltr">{{ Money::format($quote['vat']) }}</bdi> ر.س</dd>
                        </div>
                    </dl>

                    {{-- الكوبون --}}
                    <div class="mt-5 border-t border-stone-100 pt-5">
                        @if ($coupon)
                            <form method="POST" action="{{ route('checkout.coupon.remove') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-secondary font-medium text-stone-600 underline-offset-4 hover:text-red-700 hover:underline">إزالة الكوبون</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('checkout.coupon') }}" class="flex items-end gap-2">
                                @csrf
                                <div class="min-w-0 flex-1">
                                    <x-form.input name="coupon" label="كوبون خصم (اختياري)" ltr autocomplete="off" class="uppercase" />
                                </div>
                                <x-ui.button variant="secondary" class="shrink-0">تطبيق</x-ui.button>
                            </form>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('checkout.store') }}" class="mt-6">
                        @csrf
                        <x-ui.button size="lg" class="w-full">
                            @if ((float) $quote['total'] === 0.0)
                                فعّل اشتراكك
                            @else
                                <x-heroicon-m-lock-closed class="size-5" aria-hidden="true" />
                                ادفع <bdi dir="ltr">{{ Money::format($quote['total']) }}</bdi> ر.س
                            @endif
                        </x-ui.button>
                    </form>
                    <p class="mt-3 text-center text-meta text-stone-500">
                        @if ((float) $quote['total'] === 0.0)
                            الكوبون يغطي المبلغ كاملاً، فيُفعَّل اشتراكك مباشرة.
                        @else
                            ستنتقل إلى صفحة الدفع الآمنة في ماي فاتورة، ثم تعود إلى المنصة تلقائياً.
                        @endif
                    </p>
                </section>
            </div>
        @endif
    </div>
</x-layouts.app>
