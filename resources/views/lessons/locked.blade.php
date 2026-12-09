<x-layouts.app :title="$lesson->title">
    <section class="mx-auto max-w-xl rounded-3xl border border-stone-900/10 bg-white p-8 text-center animate-enter sm:p-10" aria-labelledby="locked-title">
        <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
            <x-heroicon-o-lock-closed class="size-7" aria-hidden="true" />
        </span>
        <h1 id="locked-title" class="mt-5 text-balance text-heading font-semibold text-ink">هذا الدرس ضمن «{{ $level->title }}»</h1>
        <p class="mt-3 text-body text-stone-600">اشترك في المستوى لتشاهد «{{ $lesson->title }}» وبقية دروسه وتمارينه.</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <x-ui.button :href="route('dashboard')">
                العودة إلى لوحة التعلم
            </x-ui.button>
            <x-ui.button :href="route('home').'#curriculum'" variant="secondary">تصفّح المنهج</x-ui.button>
        </div>
    </section>
</x-layouts.app>
