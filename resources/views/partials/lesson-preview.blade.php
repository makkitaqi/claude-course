{{-- معاينة صفحة الدرس: مشغّل عليه العلامة المائية، وقائمة دروس الوحدة --}}
@php($lessons = $module->lessons->take(4))
<figure class="rounded-2xl border border-slate-200 bg-white p-3 shadow-[0_12px_32px_rgba(15,23,42,0.06)]">
    <figcaption class="sr-only">معاينة لصفحة الدرس داخل المنصة</figcaption>
    <div aria-hidden="true">
        <div class="flex items-center justify-between px-2 pb-3 pt-1">
            <span class="text-meta text-slate-500">المستوى 1 · {{ $module->title }}</span>
            <span class="text-meta text-slate-500">الدرس 2 من {{ $module->lessons->count() }}</span>
        </div>

        <div class="relative aspect-video overflow-hidden rounded-xl bg-slate-900">
            <span class="absolute left-1/2 top-1/2 flex size-14 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-white/95 text-slate-900">
                <svg viewBox="0 0 24 24" class="size-6 -translate-x-0.5" fill="currentColor"><path d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11.24-6.86a1 1 0 0 0 0-1.72L9.5 4.28A1 1 0 0 0 8 5.14Z"/></svg>
            </span>
            <span class="absolute bottom-10 right-6 text-meta text-white/40" dir="rtl">سارة أحمد · <bdi dir="ltr">051 234 5678</bdi></span>
            <div class="absolute inset-x-4 bottom-4 flex items-center gap-3">
                <span class="text-meta text-white/70" dir="ltr">04:12</span>
                <span class="h-1 flex-1 rounded-full bg-white/20"><span class="block h-1 w-2/5 rounded-full bg-teal-400"></span></span>
                <span class="text-meta text-white/70" dir="ltr">11:30</span>
            </div>
        </div>

        <ol class="mt-3 divide-y divide-slate-100">
            @foreach ($lessons as $lesson)
                <li class="flex items-center gap-3 px-2 py-2.5 text-secondary">
                    @if ($loop->first)
                        <x-heroicon-s-check-circle class="size-5 shrink-0 text-brand-700" />
                        <span class="flex-1 text-slate-500">{{ $lesson->title }}</span>
                    @elseif ($loop->index === 1)
                        <x-heroicon-s-play-circle class="size-5 shrink-0 text-slate-900" />
                        <span class="flex-1 font-medium text-slate-900">{{ $lesson->title }}</span>
                        <span class="text-meta text-slate-500">قيد المشاهدة</span>
                    @else
                        <x-heroicon-o-play-circle class="size-5 shrink-0 text-slate-400" />
                        <span class="flex-1 text-slate-700">{{ $lesson->title }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
</figure>
