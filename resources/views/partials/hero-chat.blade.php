{{--
    محادثة عرض متحركة في البطل: تُكتب الرسالة حرفاً حرفاً ثم يظهر الرد نقطةً نقطة،
    وتتنقل بين ثلاثة تمارين من واقع العمل. زخرفية بالكامل (aria-hidden).
    بدون JavaScript أو مع «تقليل الحركة» يظهر التمرين الأول مكتملاً وثابتاً.
--}}
@php
    $scenarios = [
        [
            'task' => 'تلخيص تقرير للمدير',
            'prompt' => 'لخّص تقرير الربع الثالث في نقاط قصيرة لمديري، وأبرز المخاطر.',
            'intro' => 'إليك الملخص في أربع نقاط:',
            'points' => ['المبيعات ارتفعت 12٪ عن الربع السابق.', 'تأخر توريد مكوّنين رئيسيين أسبوعين.', 'الخطر الأبرز: ارتفاع تكلفة الشحن 8٪.', 'التوصية: إضافة مورّد بديل قبل الربع القادم.'],
        ],
        [
            'task' => 'رد رسمي على عميل',
            'prompt' => 'اكتب رداً مهذباً على عميل يطلب تمديد موعد التسليم أسبوعاً.',
            'intro' => 'مسودة الرد:',
            'points' => ['نشكركم على تواصلكم وتوضيح ظروفكم.', 'يسعدنا تمديد موعد التسليم إلى الخميس القادم.', 'نرجو تأكيد الموعد الجديد بالرد على هذه الرسالة.'],
        ],
        [
            'task' => 'تحليل ملف مبيعات',
            'prompt' => 'من ملف المبيعات المرفق: ما أفضل ثلاث مدن أداءً هذا الشهر؟',
            'intro' => 'أفضل المدن أداءً هذا الشهر:',
            'points' => ['الرياض: 412 طلباً، بزيادة 9٪.', 'جدة: 288 طلباً، بزيادة 4٪.', 'الدمام: 173 طلباً، بزيادة 15٪.'],
        ],
    ];
    $first = $scenarios[0];
@endphp
<div class="relative animate-enter [animation-delay:250ms]" aria-hidden="true">
    {{-- توهّج خلف البطاقة --}}
    <div class="absolute -inset-6 -z-10 rounded-[2.5rem] bg-linear-to-br from-brand-300/50 via-brand-100/40 to-amber-200/50 blur-2xl"></div>

    <div data-chat class="relative overflow-hidden rounded-3xl border border-stone-900/10 bg-white shadow-[0_40px_80px_-40px_rgb(61_20_10/0.45)]">
        <script type="application/json">@json($scenarios)</script>

        <div class="flex items-center gap-3 border-b border-stone-100 px-5 py-4">
            <span class="flex size-10 items-center justify-center rounded-xl bg-linear-to-br from-brand-400 to-brand-600 text-white shadow-[inset_0_1px_0_rgb(255_255_255/0.25)]">
                <x-heroicon-s-sparkles class="size-5" />
            </span>
            <div class="min-w-0 flex-1">
                <p data-chat-task class="truncate text-secondary font-medium text-ink">{{ $first['task'] }}</p>
                <p class="flex items-center gap-1.5 text-meta text-stone-500">
                    <span class="relative flex size-2">
                        <span data-motion="decorative" class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex size-2 rounded-full bg-emerald-500"></span>
                    </span>
                    تمرين الوحدة · قيد التطبيق
                </p>
            </div>
        </div>

        <div class="h-[29rem] space-y-3.5 overflow-hidden bg-canvas/70 px-5 py-5 sm:h-[25rem]">
            <div class="flex items-start gap-3">
                <span class="mt-1 flex size-7 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                    <x-heroicon-s-sparkles class="size-4" />
                </span>
                <p class="rounded-2xl rounded-ss-md border border-stone-200 bg-white px-4 py-2.5 text-secondary text-stone-700">أهلاً بك. ما المهمة التي تريد إنجازها اليوم؟</p>
            </div>

            <div data-chat-user class="ms-auto w-fit max-w-[85%] rounded-2xl rounded-ee-md bg-ink px-4 py-3 text-secondary text-white">
                <span data-chat-user-text>{{ $first['prompt'] }}</span>
            </div>

            <div data-chat-typing hidden class="flex w-fit items-center gap-1.5 rounded-2xl rounded-ss-md border border-stone-200 bg-white px-4 py-3.5">
                <span class="size-2 animate-pulse rounded-full bg-brand-400"></span>
                <span class="size-2 animate-pulse rounded-full bg-brand-400 [animation-delay:150ms]"></span>
                <span class="size-2 animate-pulse rounded-full bg-brand-400 [animation-delay:300ms]"></span>
            </div>

            <div data-chat-reply class="flex items-start gap-3">
                <span class="mt-1 flex size-7 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                    <x-heroicon-s-sparkles class="size-4" />
                </span>
                <div class="min-w-0 flex-1 rounded-2xl rounded-ss-md border border-stone-200 bg-white px-4 py-3 text-secondary text-stone-700">
                    <p data-chat-reply-intro class="font-medium text-ink">{{ $first['intro'] }}</p>
                    <ul data-chat-reply-list class="mt-2 list-disc space-y-1 ps-5 marker:text-brand-500">
                        @foreach ($first['points'] as $point)
                            <li>{{ $point }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <div data-chat-done class="flex w-fit items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-meta font-medium text-emerald-800 animate-enter">
                <x-heroicon-s-check-circle class="size-4 text-emerald-600" />
                أنجزت التمرين، وأُرسل للمراجعة
            </div>
        </div>

        <div class="flex items-center gap-3 border-t border-stone-100 px-4 py-3">
            <div class="flex h-11 min-w-0 flex-1 items-center rounded-xl border border-stone-200 bg-canvas/60 px-4 text-secondary text-ink">
                <span data-chat-prompt class="min-w-0 overflow-hidden whitespace-nowrap empty:before:text-stone-400 empty:before:content-['اكتب_طلبك…']"></span>
                <span data-chat-caret hidden class="ms-0.5 inline-block h-5 w-0.5 shrink-0 rounded bg-brand-500 animate-caret"></span>
            </div>
            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-white">
                <x-heroicon-m-arrow-up class="size-5" />
            </span>
        </div>
    </div>

    {{-- بطاقات عائمة --}}
    <div data-motion="decorative" class="absolute -left-10 -top-12 hidden w-56 animate-float rounded-2xl border border-stone-900/10 bg-white p-3.5 shadow-[0_20px_40px_-20px_rgb(28_20_16/0.3)] sm:block">
        <div class="flex items-center gap-2.5">
            <span class="flex size-8 items-center justify-center rounded-lg bg-ink text-white">
                <x-heroicon-s-play class="size-4" />
            </span>
            <div class="min-w-0">
                <p class="text-meta text-stone-500">الدرس 2 من 40</p>
                <p class="truncate text-secondary font-medium text-ink">كيف يعمل Claude</p>
            </div>
        </div>
        <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-stone-100">
            <div class="progress-fill h-full rounded-full bg-linear-to-l from-brand-400 to-brand-600" style="--p: .62"></div>
        </div>
    </div>

    <div data-motion="decorative" class="absolute -bottom-7 -right-6 hidden animate-float items-center gap-3 rounded-2xl border border-stone-900/10 bg-white py-3 pe-5 ps-3 shadow-[0_20px_40px_-20px_rgb(28_20_16/0.3)] [animation-delay:-3s] sm:flex">
        <span class="flex size-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
            <x-heroicon-o-academic-cap class="size-6" />
        </span>
        <div>
            <p class="text-secondary font-medium text-ink">شهادة المستوى الأول</p>
            <p class="text-meta text-stone-500">برقم تسلسلي قابل للتحقق</p>
        </div>
    </div>
</div>
