@php
    use App\Enums\OrderStatus;
    use App\Support\Money;
@endphp
<x-layouts.app title="مشترياتي">
    <div>
        <div class="flex flex-wrap items-end justify-between gap-4 animate-enter">
            <div>
                <h1 class="text-heading font-semibold text-ink sm:text-title">مشترياتي</h1>
                <p class="mt-2 text-body text-stone-600">طلبات اشتراكك وحالة كل منها. الأسعار شاملة ضريبة القيمة المضافة.</p>
            </div>
        </div>

        @error('checkout')
            <x-alert tone="error" class="mt-6">{{ $message }}</x-alert>
        @enderror

        <section class="mt-8 overflow-hidden rounded-3xl border border-stone-900/10 bg-white animate-enter [animation-delay:80ms]" aria-label="الطلبات">
            @forelse ($orders as $order)
                @php
                    $vat = round((float) $order->total * $vatRate / (100 + $vatRate), 2);
                    $tone = match ($order->status) {
                        OrderStatus::Paid => 'bg-emerald-50 text-emerald-800',
                        OrderStatus::Pending => 'bg-amber-50 text-amber-800',
                        default => 'bg-stone-100 text-stone-700',
                    };
                @endphp
                <article class="flex flex-wrap items-start justify-between gap-4 border-b border-stone-100 px-6 py-5 last:border-b-0">
                    <div class="min-w-0">
                        <h2 class="text-body font-semibold text-ink">{{ $order->items[0]['title'] ?? 'الدورة' }}</h2>
                        <p class="mt-1 text-secondary text-stone-600">
                            طلب رقم <bdi dir="ltr">{{ $order->id }}</bdi> · {{ $order->created_at->translatedFormat('j F Y') }}
                            @if ($order->coupon)
                                · كوبون <bdi dir="ltr">{{ $order->coupon->code }}</bdi>
                            @endif
                        </p>
                    </div>
                    <div class="text-end">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-meta font-medium {{ $tone }}">{{ $order->status->getLabel() }}</span>
                        <p class="mt-2 text-body font-semibold text-ink tabular-nums"><bdi dir="ltr">{{ Money::format($order->total) }}</bdi> ر.س</p>
                        @if ((float) $order->total > 0)
                            <p class="text-meta text-stone-500">منها ضريبة <bdi dir="ltr">{{ Money::format($vat) }}</bdi> ر.س</p>
                        @endif
                    </div>
                </article>
            @empty
                <div class="px-6 py-12 text-center">
                    <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><x-heroicon-o-receipt-percent class="size-6" aria-hidden="true" /></span>
                    <p class="mt-4 text-body font-medium text-ink">لا توجد طلبات بعد</p>
                    <p class="mt-1 text-secondary text-stone-600">اشترك في الدورة كاملة لتفتح كل مستوياتها.</p>
                    <x-ui.button :href="route('checkout.show')" class="mt-5">اشترك الآن</x-ui.button>
                </div>
            @endforelse
        </section>
    </div>
</x-layouts.app>
