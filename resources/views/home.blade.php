<x-layouts.app>
    @if ($course)
        <section class="py-6">
            <h1 class="text-3xl font-bold leading-tight sm:text-4xl">{{ $course->title }}</h1>
            @if ($course->description)
                <p class="mt-4 max-w-2xl text-lg leading-8 text-stone-700">{{ $course->description }}</p>
            @endif
            @guest
                <a href="{{ route('register') }}" class="mt-6 inline-flex rounded-lg bg-teal-700 px-5 py-3 font-semibold text-white hover:bg-teal-800">أنشئ حسابك وابدأ</a>
            @endguest
        </section>

        <section id="curriculum" class="mt-8" aria-labelledby="curriculum-title">
            <h2 id="curriculum-title" class="text-2xl font-semibold">منهج الدورة</h2>
            <p class="mt-1 text-stone-600">{{ \App\Support\Arabic::levels($course->levels->count()) }} و{{ \App\Support\Arabic::modules($course->levels->sum(fn ($l) => $l->modules->count())) }}، لكل وحدة تمرين تطبيقي.</p>

            <ol class="mt-6 space-y-6">
                @foreach ($course->levels as $level)
                    <li class="rounded-xl border border-stone-200 bg-white p-5">
                        <h3 class="text-lg font-semibold">
                            <span class="text-teal-800">المستوى {{ $loop->iteration }}:</span> {{ $level->title }}
                        </h3>
                        @if ($level->description)
                            <p class="mt-1 text-sm text-stone-600">{{ $level->description }}</p>
                        @endif

                        <ul class="mt-4 divide-y divide-stone-100">
                            @foreach ($level->modules as $module)
                                <li class="py-3">
                                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                                        <span class="font-medium">{{ $module->title }}</span>
                                        <span class="text-sm text-stone-500">{{ \App\Support\Arabic::lessons($module->lessons_count) }}</span>
                                    </div>
                                    @foreach ($module->exercises as $exercise)
                                        <p class="mt-1 text-sm text-stone-600">التمرين: {{ $exercise->title }}</p>
                                    @endforeach
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ol>
        </section>
    @else
        <section class="py-16 text-center">
            <h1 class="text-2xl font-semibold">الدورة قيد الإعداد</h1>
            <p class="mt-2 text-stone-600">ستُنشر الدورة هنا قريباً.</p>
        </section>
    @endif
</x-layouts.app>
