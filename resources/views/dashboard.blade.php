<x-layouts.app title="لوحة التعلم">
    <h1 class="text-2xl font-semibold">مرحباً، {{ $user->name }}</h1>

    @if ($course)
        <p class="mt-2 text-stone-600">{{ $course->title }}</p>

        <ol class="mt-6 grid gap-4 sm:grid-cols-2">
            @foreach ($course->levels as $level)
                <li class="rounded-xl border border-stone-200 bg-white p-5">
                    <p class="text-sm font-medium text-teal-800">المستوى {{ $loop->iteration }}</p>
                    <h2 class="mt-1 text-lg font-semibold">{{ $level->title }}</h2>
                    <p class="mt-2 text-sm text-stone-600">{{ \App\Support\Arabic::modules($level->modules_count) }}، {{ \App\Support\Arabic::lessons($level->lessons_count) }}</p>
                </li>
            @endforeach
        </ol>

        <p class="mt-6 text-sm text-stone-600">ستظهر هنا دروسك وتقدمك عند فتح الدورة للمشاهدة.</p>
    @else
        <p class="mt-2 text-stone-600">الدورة قيد الإعداد.</p>
    @endif
</x-layouts.app>
