@php
    use App\Enums\VideoStatus;
    use App\Support\Arabic;
@endphp

<x-dynamic-component :component="$user ? 'layouts.app' : 'layouts.site'" :title="$lesson->title">
    @if ($playerUrl && $user)
        @push('head')
            <script src="https://embed.cloudflarestream.com/embed/sdk.latest.js" defer></script>
            @vite('resources/js/lesson-player.js')
        @endpush
    @endif

    <div @class(['mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-10' => ! $user])>
        <nav aria-label="مسار الدرس" class="flex flex-wrap items-center gap-1.5 text-secondary text-stone-500">
            <a href="{{ $user ? route('dashboard') : route('home').'#curriculum' }}" class="transition-colors hover:text-brand-700">{{ $user ? 'لوحة التعلم' : 'المنهج' }}</a>
            <x-heroicon-m-chevron-left class="size-4 text-stone-400" aria-hidden="true" />
            <span>{{ $level->title }}</span>
            <x-heroicon-m-chevron-left class="size-4 text-stone-400" aria-hidden="true" />
            <span class="text-stone-700">{{ $module->title }}</span>
        </nav>

        <div class="mt-5 grid gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="min-w-0">
                {{-- ===== المشغّل ===== --}}
                <div class="overflow-hidden rounded-3xl bg-ink shadow-[0_30px_60px_-40px_rgb(61_20_10/0.6)] ring-1 ring-stone-900/10 animate-enter">
                    <div class="aspect-video">
                        @if ($playerUrl)
                            <iframe
                                src="{{ $playerUrl }}"
                                data-lesson-player
                                @if ($user) data-progress-url="{{ route('lessons.progress', $lesson) }}" @endif
                                title="فيديو الدرس: {{ $lesson->title }}"
                                class="size-full border-0"
                                allow="accelerometer; gyroscope; autoplay; encrypted-media; picture-in-picture; fullscreen"
                                allowfullscreen
                            ></iframe>
                        @else
                            <div class="relative isolate flex size-full flex-col items-center justify-center gap-3 overflow-hidden p-6 text-center">
                                <div class="bg-grid-light absolute inset-0 -z-10 [mask-image:radial-gradient(ellipse_at_center,black,transparent_70%)]" aria-hidden="true"></div>
                                <span class="flex size-14 items-center justify-center rounded-2xl bg-white/10 text-brand-300">
                                    @if ($videoStatus === VideoStatus::Processing || $videoStatus === VideoStatus::Pending)
                                        <x-heroicon-o-clock class="size-7" aria-hidden="true" />
                                    @else
                                        <x-heroicon-o-film class="size-7" aria-hidden="true" />
                                    @endif
                                </span>
                                @if ($videoStatus === VideoStatus::Processing || $videoStatus === VideoStatus::Pending)
                                    <p class="text-lead font-medium text-white">الفيديو قيد التجهيز</p>
                                    <p class="max-w-sm text-secondary text-stone-400">يتاح للمشاهدة خلال دقائق. حدّث الصفحة بعد قليل.</p>
                                @elseif ($videoStatus === VideoStatus::Failed)
                                    <p class="text-lead font-medium text-white">تعذّر تجهيز الفيديو</p>
                                    <p class="max-w-sm text-secondary text-stone-400">سيعيد فريق الدورة رفعه قريباً. تابع وصف الدرس ومرفقاته أدناه.</p>
                                @else
                                    <p class="text-lead font-medium text-white">لم يُرفع فيديو هذا الدرس بعد</p>
                                    <p class="max-w-sm text-secondary text-stone-400">تابع وصف الدرس ومرفقاته أدناه.</p>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                {{-- ===== عنوان الدرس والإجراءات ===== --}}
                <div class="mt-7 flex flex-wrap items-start justify-between gap-x-6 gap-y-4">
                    <div class="min-w-0">
                        <p class="text-secondary font-medium text-brand-700">الدرس <bdi dir="ltr">{{ $positionInModule }}</bdi> من <bdi dir="ltr">{{ $moduleLessonCount }}</bdi> · {{ $module->title }}</p>
                        <h1 class="mt-1.5 text-balance text-heading font-semibold text-ink sm:text-title">{{ $lesson->title }}</h1>
                        <div class="mt-3 flex flex-wrap items-center gap-3 text-secondary text-stone-600">
                            @if ($duration)
                                <span class="flex items-center gap-1.5"><x-heroicon-o-clock class="size-4 text-stone-400" aria-hidden="true" />{{ Arabic::minutes($duration) }}</span>
                            @endif
                            @if ($lesson->is_free_preview)
                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-meta font-medium text-emerald-800">درس تعريفي مجاني</span>
                            @endif
                        </div>
                    </div>

                    @if ($user)
                        <div class="flex flex-wrap items-center gap-2">
                            <p data-completed-badge @if (! $isCompleted) hidden @endif class="flex h-12 items-center gap-2 rounded-xl bg-emerald-50 px-4 text-secondary font-medium text-emerald-800">
                                <x-heroicon-s-check-badge class="size-5" aria-hidden="true" />
                                أكملت هذا الدرس
                            </p>
                            @unless ($isCompleted)
                                <form data-complete-form method="POST" action="{{ route('lessons.complete', $lesson) }}">
                                    @csrf
                                    <x-ui.button>
                                        <x-heroicon-m-check class="size-5" aria-hidden="true" />
                                        أكملت الدرس
                                    </x-ui.button>
                                </form>
                            @endunless
                            @if ($nextLesson)
                                <x-ui.button :href="route('lessons.show', $nextLesson)" variant="secondary">
                                    الدرس التالي
                                    <x-heroicon-m-arrow-left class="size-4 transition-transform duration-200 group-hover/btn:-translate-x-0.5" aria-hidden="true" />
                                </x-ui.button>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- ===== تمرين الوحدة بعد آخر دروسها ===== --}}
                @if ($moduleExercise && $levelEntitled)
                    @php $moduleExerciseStatus = $exerciseStatus[$moduleExercise->id] ?? null; @endphp
                    <section class="mt-8 flex flex-wrap items-center justify-between gap-4 rounded-3xl border border-amber-200 bg-linear-to-l from-amber-50 to-white p-6" aria-labelledby="module-exercise">
                        <div class="flex items-start gap-4">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-amber-100 text-amber-700"><x-heroicon-o-pencil-square class="size-6" aria-hidden="true" /></span>
                            <div>
                                <p class="text-meta font-medium text-amber-800">أنهيت دروس الوحدة؟ حان وقت التطبيق</p>
                                <h2 id="module-exercise" class="mt-0.5 text-body font-semibold text-ink">{{ $moduleExercise->title }}</h2>
                                @if ($moduleExerciseStatus)
                                    <p class="mt-0.5 text-secondary text-stone-600">{{ $moduleExerciseStatus->getLabel() }}</p>
                                @endif
                            </div>
                        </div>
                        <x-ui.button :href="route('exercises.show', $moduleExercise)" variant="secondary">
                            {{ $moduleExerciseStatus ? 'اعرض التمرين' : 'ابدأ التمرين' }}
                            <x-heroicon-m-arrow-left class="size-4 transition-transform duration-200 group-hover/btn:-translate-x-0.5" aria-hidden="true" />
                        </x-ui.button>
                    </section>
                @endif

                {{-- ===== دعوة الزائر بعد الدرس التعريفي ===== --}}
                @guest
                    <section class="relative isolate mt-8 overflow-hidden rounded-3xl bg-linear-to-br from-brand-500 via-brand-600 to-brand-800 p-6 text-white sm:p-8">
                        <div data-motion="decorative" class="pointer-events-none absolute -left-20 -top-24 -z-10 size-72 rounded-full bg-amber-300/30 blur-3xl animate-drift" aria-hidden="true"></div>
                        <h2 class="text-subheading font-semibold">أعجبك الدرس؟</h2>
                        <p class="mt-2 max-w-lg text-body text-white/85">أنشئ حسابك لتتابع تقدّمك، ثم اشترك في المستوى الأول لتكمل بقية دروسه وتمارينه.</p>
                        <div class="mt-6 flex flex-wrap gap-3">
                            <x-ui.button :href="route('register')" variant="inverse">
                                أنشئ حسابك
                                <x-heroicon-m-arrow-left class="size-4 transition-transform duration-200 group-hover/btn:-translate-x-0.5" aria-hidden="true" />
                            </x-ui.button>
                            <x-ui.button :href="route('login')" variant="outline-inverse">لديّ حساب</x-ui.button>
                        </div>
                    </section>
                @endguest

                {{-- ===== وصف الدرس ومرفقاته ===== --}}
                @if (filled($lesson->summary) || filled($lesson->resources))
                    <section class="mt-8 rounded-3xl border border-stone-900/10 bg-white p-6 sm:p-8" aria-labelledby="about-lesson">
                        @if (filled($lesson->summary))
                            <h2 id="about-lesson" class="text-lead font-semibold text-ink">عن هذا الدرس</h2>
                            <p class="mt-3 whitespace-pre-line text-body text-stone-700">{{ $lesson->summary }}</p>
                        @endif

                        @if (filled($lesson->resources))
                            <h2 @class(['text-lead font-semibold text-ink', 'mt-8' => filled($lesson->summary)]) @if (blank($lesson->summary)) id="about-lesson" @endif>المرفقات</h2>
                            <ul class="mt-3 divide-y divide-stone-100 overflow-hidden rounded-2xl border border-stone-200">
                                @foreach ($lesson->resources as $resource)
                                    <li>
                                        <a href="{{ $resource['url'] }}" target="_blank" rel="noopener noreferrer" class="group flex items-center gap-3 px-4 py-3 text-secondary text-stone-700 transition-colors duration-150 hover:bg-canvas">
                                            <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                                                <x-heroicon-o-paper-clip class="size-4" aria-hidden="true" />
                                            </span>
                                            <span class="flex-1">{{ $resource['title'] }}</span>
                                            <x-heroicon-m-arrow-up-left class="size-4 text-stone-400 transition-colors group-hover:text-brand-600" aria-hidden="true" />
                                            <span class="sr-only">(يفتح في نافذة جديدة)</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                @endif
            </div>

            {{-- ===== دروس المستوى ===== --}}
            <aside class="lg:sticky lg:top-24 lg:self-start" aria-labelledby="level-lessons">
                <div class="overflow-hidden rounded-3xl border border-stone-900/10 bg-white">
                    <div class="border-b border-stone-100 px-5 py-4">
                        <h2 id="level-lessons" class="text-body font-semibold text-ink">{{ $level->title }}</h2>
                        @if ($user)
                            @php
                                $levelLessonIds = $sidebarModules->flatMap->lessons->pluck('id');
                                $doneInLevel = $levelLessonIds->intersect($completedIds)->count();
                            @endphp
                            <div class="mt-2 flex items-center gap-3">
                                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-stone-100" role="progressbar" aria-label="إكمال المستوى" aria-valuemin="0" aria-valuemax="{{ $levelLessonIds->count() }}" aria-valuenow="{{ $doneInLevel }}">
                                    <div class="progress-fill h-full rounded-full bg-linear-to-l from-brand-400 to-brand-600" style="--p: {{ $levelLessonIds->count() ? $doneInLevel / $levelLessonIds->count() : 0 }}"></div>
                                </div>
                                <span class="shrink-0 text-meta text-stone-500 tabular-nums">{{ $doneInLevel }} من {{ $levelLessonIds->count() }}</span>
                            </div>
                        @endif
                    </div>

                    <div class="max-h-[32rem] space-y-5 overflow-y-auto p-3 lg:max-h-[calc(100vh-14rem)]">
                        @foreach ($sidebarModules as $sidebarModule)
                            <div>
                                <h3 class="px-2 pt-2 text-meta font-medium text-stone-500">{{ $sidebarModule->title }}</h3>
                                <ol class="mt-1.5 space-y-0.5">
                                    @foreach ($sidebarModule->lessons as $item)
                                        @php
                                            $isCurrent = $item->id === $lesson->id;
                                            $isDone = $completedIds->contains($item->id);
                                            $isOpen = $canWatch($item);
                                        @endphp
                                        <li>
                                            @if ($isOpen)
                                                <a href="{{ route('lessons.show', $item) }}" @if ($isCurrent) aria-current="page" @endif @class([
                                                    'flex items-start gap-3 rounded-xl px-2 py-2 text-secondary transition-colors duration-150',
                                                    'bg-brand-50 text-brand-800 ring-1 ring-brand-200' => $isCurrent,
                                                    'text-stone-700 hover:bg-canvas' => ! $isCurrent,
                                                ])>
                                            @else
                                                <span class="flex items-start gap-3 rounded-xl px-2 py-2 text-secondary text-stone-400">
                                            @endif
                                                <span @class([
                                                    'mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full',
                                                    'bg-brand-600 text-white' => $isCurrent,
                                                    'bg-emerald-100 text-emerald-700' => ! $isCurrent && $isDone,
                                                    'bg-stone-100 text-stone-500' => ! $isCurrent && ! $isDone,
                                                ])>
                                                    @if ($isCurrent)
                                                        <x-heroicon-s-play class="size-3" aria-hidden="true" />
                                                    @elseif ($isDone)
                                                        <x-heroicon-m-check class="size-3.5" aria-hidden="true" />
                                                    @elseif (! $isOpen)
                                                        <x-heroicon-m-lock-closed class="size-3" aria-hidden="true" />
                                                    @else
                                                        <span class="text-meta tabular-nums">{{ $loop->iteration }}</span>
                                                    @endif
                                                </span>
                                                <span class="min-w-0 flex-1">
                                                    <span class="line-clamp-2">{{ $item->title }}</span>
                                                    @if ($item->duration_seconds)
                                                        <span class="mt-0.5 block text-meta text-stone-500">{{ Arabic::minutes($item->duration_seconds) }}</span>
                                                    @endif
                                                </span>
                                                @if ($isDone && ! $isCurrent)
                                                    <span class="sr-only">(مكتمل)</span>
                                                @elseif (! $isOpen)
                                                    <span class="sr-only">(يتطلب الاشتراك)</span>
                                                @endif
                                            @if ($isOpen)
                                                </a>
                                            @else
                                                </span>
                                            @endif
                                        </li>
                                    @endforeach
                                    @foreach ($sidebarModule->exercises as $exerciseItem)
                                        @php $exStatus = $exerciseStatus[$exerciseItem->id] ?? null; @endphp
                                        <li>
                                            @if ($levelEntitled)
                                                <a href="{{ route('exercises.show', $exerciseItem) }}" class="flex items-start gap-3 rounded-xl bg-amber-50/60 px-2 py-2 text-secondary text-stone-700 transition-colors duration-150 hover:bg-amber-50">
                                            @else
                                                <span class="flex items-start gap-3 rounded-xl px-2 py-2 text-secondary text-stone-400">
                                            @endif
                                                <span @class([
                                                    'mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full',
                                                    'bg-emerald-100 text-emerald-700' => $exStatus === \App\Enums\SubmissionStatus::Approved,
                                                    'bg-amber-100 text-amber-700' => $exStatus === \App\Enums\SubmissionStatus::Pending || $exStatus === null,
                                                    'bg-rose-100 text-rose-700' => $exStatus === \App\Enums\SubmissionStatus::NeedsRevision,
                                                ])>
                                                    @if ($exStatus === \App\Enums\SubmissionStatus::Approved)
                                                        <x-heroicon-m-check class="size-3.5" aria-hidden="true" />
                                                    @elseif ($exStatus === \App\Enums\SubmissionStatus::Pending)
                                                        <x-heroicon-m-clock class="size-3.5" aria-hidden="true" />
                                                    @else
                                                        <x-heroicon-m-pencil class="size-3" aria-hidden="true" />
                                                    @endif
                                                </span>
                                                <span class="min-w-0 flex-1">
                                                    <span class="block text-meta font-medium text-amber-800">التمرين</span>
                                                    <span class="line-clamp-2">{{ $exerciseItem->title }}</span>
                                                    @if ($exStatus)
                                                        <span class="mt-0.5 block text-meta text-stone-500">{{ $exStatus->getLabel() }}</span>
                                                    @endif
                                                </span>
                                            @if ($levelEntitled)
                                                </a>
                                            @else
                                                </span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            </div>
                        @endforeach
                    </div>
                </div>
            </aside>
        </div>
    </div>
</x-dynamic-component>
