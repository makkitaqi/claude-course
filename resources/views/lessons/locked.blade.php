<x-layouts.app :title="$lesson->title">
    <section class="mx-auto max-w-xl rounded-3xl border border-stone-900/10 bg-white p-8 text-center animate-enter sm:p-10" aria-labelledby="locked-title">
        <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
            <x-heroicon-o-lock-closed class="size-7" aria-hidden="true" />
        </span>
        <h1 id="locked-title" class="mt-5 text-balance text-heading font-semibold text-ink">هذا الدرس للمشتركين في الدورة</h1>
        <p class="mt-3 text-body text-stone-600">اشترك في الدورة كاملة لتشاهد «{{ $lesson->title }}» وكل الدروس والتمارين في المستويات الأربعة.</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <x-ui.button :href="route('checkout.show')">
                اشترك في الدورة
                <x-heroicon-m-arrow-left class="size-4 transition-transform duration-200 group-hover/btn:-translate-x-0.5" aria-hidden="true" />
            </x-ui.button>
            <x-ui.button :href="route('dashboard')" variant="secondary">العودة إلى لوحة التعلم</x-ui.button>
        </div>
    </section>
</x-layouts.app>
