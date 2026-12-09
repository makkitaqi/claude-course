<x-layouts.site title="التحقق من شهادة">
    <section class="mx-auto max-w-2xl px-4 py-16 sm:px-6 sm:py-24">
        <div class="text-center animate-enter">
            <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
                <x-heroicon-o-shield-check class="size-7" aria-hidden="true" />
            </span>
            <h1 class="mt-5 text-heading font-semibold text-ink sm:text-title">التحقق من شهادة</h1>
            <p class="mt-3 text-lead text-stone-600">اكتب الرقم التسلسلي المطبوع على الشهادة.</p>
        </div>

        <form method="GET" action="{{ route('certificates.lookup') }}" class="mt-8 flex items-end gap-2 animate-enter [animation-delay:80ms]">
            <div class="min-w-0 flex-1">
                <x-form.input name="serial" label="الرقم التسلسلي" :value="$serial" ltr placeholder="DHK-2026-XXXXXXXX" autocomplete="off" required />
            </div>
            <x-ui.button type="submit" class="shrink-0">تحقق</x-ui.button>
        </form>

        @if ($certificate)
            <article class="mt-8 overflow-hidden rounded-3xl border border-emerald-200 bg-white animate-enter [animation-delay:140ms]">
                <div class="flex items-center gap-3 bg-emerald-50 px-6 py-4 text-emerald-800">
                    <x-heroicon-s-check-badge class="size-6" aria-hidden="true" />
                    <p class="text-body font-semibold">شهادة صحيحة صادرة من منصة ذكاء</p>
                </div>
                <dl class="grid gap-5 p-6 sm:grid-cols-2">
                    <div><dt class="text-meta text-stone-500">صاحب الشهادة</dt><dd class="mt-1 text-lead font-semibold text-ink">{{ $certificate->user->name }}</dd></div>
                    <div><dt class="text-meta text-stone-500">تاريخ الإصدار</dt><dd class="mt-1 text-body text-ink">{{ $certificate->issued_at->translatedFormat('j F Y') }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-meta text-stone-500">الدورة</dt><dd class="mt-1 text-body text-ink">{{ $certificate->course?->title }} (الدورة كاملة)</dd></div>
                    <div class="sm:col-span-2"><dt class="text-meta text-stone-500">الرقم التسلسلي</dt><dd class="mt-1 text-body text-ink" dir="ltr" style="text-align: right">{{ $certificate->serial }}</dd></div>
                </dl>
            </article>
        @elseif ($serial)
            <x-alert tone="error" class="mt-8">لم نجد شهادة بالرقم «<bdi dir="ltr">{{ $serial }}</bdi>». تأكد من كتابته كما هو مطبوع على الشهادة.</x-alert>
        @endif
    </section>
</x-layouts.site>
