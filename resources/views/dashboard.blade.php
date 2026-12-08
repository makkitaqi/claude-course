@php
    use App\Support\Arabic;
    $firstName = \Illuminate\Support\Str::before(trim($user->name), ' ') ?: $user->name;
@endphp
<x-layouts.app title="لوحة التعلم">
    @if (request()->boolean('verified'))
        <x-alert class="mb-6">فُعّل بريدك الإلكتروني. أهلاً بك في الدورة.</x-alert>
    @endif

    <div>
        <h1 class="text-heading font-semibold text-slate-900">مرحباً، {{ $firstName }}</h1>
        <p class="mt-1.5 text-body text-slate-600">
            @if ($course)
                تقدّمك في دورة «{{ $course->title }}».
            @else
                الدورة قيد الإعداد، وستظهر هنا عند نشرها.
            @endif
        </p>
    </div>

    @if ($course)
        {{-- المؤشرات --}}
        <dl class="mt-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ([
                ['label' => 'الدروس المكتملة', 'value' => $stats['lessons'], 'icon' => 'heroicon-o-play-circle'],
                ['label' => 'التمارين المقبولة', 'value' => $stats['exercises'], 'icon' => 'heroicon-o-pencil-square'],
                ['label' => 'المستويات المتاحة', 'value' => $stats['levels'], 'icon' => 'heroicon-o-lock-open'],
                ['label' => 'الشهادات', 'value' => $stats['certificates'], 'icon' => 'heroicon-o-academic-cap'],
            ] as $stat)
                <div class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-5">
                    <dt class="flex items-center gap-2 text-secondary text-slate-600">
                        <x-dynamic-component :component="$stat['icon']" class="size-5 text-slate-400" aria-hidden="true" />
                        {{ $stat['label'] }}
                    </dt>
                    <dd class="order-last flex items-baseline gap-1.5">
                        <span class="text-title font-semibold text-slate-900">{{ $stat['value'][0] }}</span>
                        <span class="text-secondary text-slate-500">من {{ $stat['value'][1] }}</span>
                    </dd>
                </div>
            @endforeach
        </dl>

        <div class="mt-8 grid items-start gap-6 lg:grid-cols-[2fr_1fr]">
            {{-- مسار التعلم --}}
            <section class="rounded-xl border border-slate-200 bg-white" aria-labelledby="path-title">
                <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
                    <h2 id="path-title" class="text-lead font-semibold text-slate-900">مسار التعلم</h2>
                    <p class="mt-0.5 text-secondary text-slate-600">يُفتح كل مستوى بعد إكمال نسبة من دروس المستوى السابق مع تمرينه.</p>
                </div>

                <ol class="divide-y divide-slate-200">
                    @foreach ($levels as $item)
                        <li class="flex gap-4 px-5 py-5 sm:px-6">
                            <span @class([
                                'flex size-9 shrink-0 items-center justify-center rounded-full text-secondary font-semibold',
                                'bg-brand-700 text-white' => $item->status === 'completed',
                                'border border-brand-700 text-brand-700' => $item->status === 'enrolled',
                                'border border-slate-200 text-slate-500' => $item->status === 'not_enrolled',
                            ])>
                                @if ($item->status === 'completed')
                                    <x-heroicon-o-check class="size-5" aria-hidden="true" />
                                @else
                                    {{ $loop->iteration }}
                                @endif
                            </span>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                                    <h3 class="text-body font-semibold text-slate-900">{{ $item->model->title }}</h3>
                                    <span @class([
                                        'flex items-center gap-1.5 text-secondary',
                                        'text-brand-700' => $item->status !== 'not_enrolled',
                                        'text-slate-500' => $item->status === 'not_enrolled',
                                    ])>
                                        @if ($item->status === 'not_enrolled')
                                            <x-heroicon-o-lock-closed class="size-4" aria-hidden="true" />
                                            غير مشترك
                                        @elseif ($item->status === 'completed')
                                            مكتمل
                                        @else
                                            مشترك
                                        @endif
                                    </span>
                                </div>
                                <p class="mt-1 text-secondary text-slate-600">{{ Arabic::modules($item->model->modules_count) }} · {{ Arabic::lessons($item->lessons_total) }}</p>

                                <div class="mt-3 flex items-center gap-3">
                                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $item->percent }}" aria-label="نسبة إكمال {{ $item->model->title }}">
                                        <div class="h-full rounded-full bg-brand-700" style="width: {{ $item->percent }}%"></div>
                                    </div>
                                    <span class="w-14 shrink-0 text-start text-meta text-slate-500">{{ $item->lessons_done }} من {{ $item->lessons_total }}</span>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>

            <div class="space-y-6">
                {{-- الدرس التالي --}}
                <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="next-title">
                    <h2 id="next-title" class="text-secondary font-medium text-slate-600">الدرس التالي</h2>
                    @if ($nextLesson)
                        <p class="mt-2 text-lead font-semibold text-slate-900">{{ $nextLesson->title }}</p>
                        <p class="mt-1 text-secondary text-slate-600">{{ $nextLessonLevel?->title }} · {{ $nextLessonModule?->title }}</p>
                    @else
                        <p class="mt-2 text-body text-slate-700">أكملت كل الدروس. أحسنت.</p>
                    @endif
                </section>

                {{-- الجلسات المباشرة --}}
                <section class="rounded-xl border border-slate-200 bg-white" aria-labelledby="live-title">
                    <h2 id="live-title" class="border-b border-slate-200 px-5 py-4 text-secondary font-medium text-slate-600 sm:px-6">الجلسات المباشرة</h2>
                    @forelse ($liveSessions as $module)
                        <a href="{{ $module->live_session_url }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-3 border-b border-slate-100 px-5 py-3.5 text-secondary last:border-b-0 hover:bg-slate-50 sm:px-6">
                            <x-heroicon-o-video-camera class="size-5 shrink-0 text-slate-400" aria-hidden="true" />
                            <span class="flex-1 text-slate-800">{{ $module->title }}</span>
                            <x-heroicon-o-arrow-up-left class="size-4 text-slate-400" aria-hidden="true" />
                        </a>
                    @empty
                        <p class="px-5 py-5 text-secondary text-slate-500 sm:px-6">لا توجد جلسات مباشرة مجدولة حالياً.</p>
                    @endforelse
                </section>
            </div>
        </div>
    @endif
</x-layouts.app>
