@php
    use App\Enums\ExerciseType;
    use App\Enums\SubmissionStatus;
    $latest = $history->first();
    $isFile = $exercise->type === ExerciseType::File;
    $pill = fn (SubmissionStatus $status): string => match ($status) {
        SubmissionStatus::Approved => 'bg-emerald-50 text-emerald-800',
        SubmissionStatus::Pending => 'bg-amber-50 text-amber-800',
        SubmissionStatus::NeedsRevision => 'bg-rose-50 text-rose-800',
    };
@endphp
<x-layouts.app :title="$exercise->title">
    <nav aria-label="مسار التمرين" class="flex flex-wrap items-center gap-1.5 text-secondary text-stone-500">
        <a href="{{ route('dashboard') }}" class="transition-colors hover:text-brand-700">لوحة التعلم</a>
        <x-heroicon-m-chevron-left class="size-4 text-stone-400" aria-hidden="true" />
        <span>{{ $level->title }}</span>
        <x-heroicon-m-chevron-left class="size-4 text-stone-400" aria-hidden="true" />
        <span class="text-stone-700">{{ $module->title }}</span>
    </nav>

    <div class="mt-5 flex flex-wrap items-start justify-between gap-4 animate-enter">
        <div class="min-w-0">
            <p class="flex items-center gap-2 text-secondary font-medium text-amber-700">
                <x-heroicon-s-pencil-square class="size-4" aria-hidden="true" />
                تمرين الوحدة · {{ $isFile ? 'تسليم ملف' : 'تسليم نصي' }}
            </p>
            <h1 class="mt-1.5 text-balance text-heading font-semibold text-ink sm:text-title">{{ $exercise->title }}</h1>
        </div>
        @if ($latest)
            <span class="rounded-full px-3 py-1 text-secondary font-medium {{ $pill($latest->status) }}">{{ $latest->status->getLabel() }}</span>
        @endif
    </div>

    <div class="mt-8 grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <div class="min-w-0 space-y-6">
            <section class="rounded-3xl border border-stone-900/10 bg-white p-6 sm:p-8 animate-enter [animation-delay:80ms]" aria-labelledby="task-title">
                <h2 id="task-title" class="text-lead font-semibold text-ink">المطلوب</h2>
                <p class="mt-3 whitespace-pre-line text-body text-stone-700">{{ $exercise->instructions ?: 'طبّق ما تعلمته في دروس هذه الوحدة على مهمة من عملك، ثم أرسل النتيجة.' }}</p>
                @if ($lastLesson)
                    <a href="{{ route('lessons.show', $lastLesson) }}" class="mt-5 inline-flex items-center gap-1.5 text-secondary font-medium text-brand-700 hover:underline">
                        <x-heroicon-m-arrow-right class="size-4" aria-hidden="true" />
                        العودة إلى دروس الوحدة
                    </a>
                @endif
            </section>

            @if ($canSubmit)
                <section class="rounded-3xl border border-brand-200 bg-white p-6 sm:p-8 animate-enter [animation-delay:140ms]" aria-labelledby="submit-title">
                    <h2 id="submit-title" class="text-lead font-semibold text-ink">{{ $latest ? 'أرسل النسخة المعدّلة' : 'أرسل تمرينك' }}</h2>
                    <p class="mt-1.5 text-secondary text-stone-600">يراجعه فريق الدورة، وتصلك ملاحظاته بالبريد وفي هذه الصفحة.</p>

                    @error('submission')
                        <x-alert tone="error" class="mt-4">{{ $message }}</x-alert>
                    @enderror

                    <form method="POST" action="{{ route('exercises.submit', $exercise) }}" enctype="multipart/form-data" class="mt-5 space-y-5">
                        @csrf
                        @if ($isFile)
                            <div>
                                <label for="file" class="block text-secondary font-medium text-stone-800">ملف التمرين</label>
                                <input id="file" name="file" type="file" required
                                    accept="{{ collect(\App\Http\Controllers\ExerciseController::FILE_TYPES)->map(fn ($t) => '.'.$t)->implode(',') }}"
                                    @error('file') aria-invalid="true" aria-describedby="file-error" @else aria-describedby="file-hint" @enderror
                                    class="mt-1.5 block w-full rounded-xl border border-stone-300 bg-white text-body text-stone-700 file:me-4 file:h-12 file:border-0 file:bg-brand-50 file:px-4 file:text-secondary file:font-medium file:text-brand-700 hover:file:bg-brand-100" />
                                @error('file')
                                    <p id="file-error" class="mt-1.5 text-meta text-red-700">{{ $message }}</p>
                                @else
                                    <p id="file-hint" class="mt-1.5 text-meta text-stone-500">PDF أو Word أو Excel أو PowerPoint أو صورة، حتى 10 ميجابايت.</p>
                                @enderror
                            </div>
                        @endif
                        <div>
                            <label for="content" class="block text-secondary font-medium text-stone-800">{{ $isFile ? 'ملاحظة للمدرب (اختيارية)' : 'إجابتك' }}</label>
                            <textarea id="content" name="content" rows="{{ $isFile ? 3 : 9 }}" @unless ($isFile) required @endunless
                                @error('content') aria-invalid="true" aria-describedby="content-error" @enderror
                                class="mt-1.5 block w-full rounded-xl border bg-white px-4 py-3 text-body text-ink outline-none transition-[border-color,box-shadow] duration-150 placeholder:text-stone-400 focus:ring-4 {{ $errors->has('content') ? 'border-red-600 focus:ring-red-600/15' : 'border-stone-300 hover:border-stone-400 focus:border-brand-600 focus:ring-brand-500/20' }}">{{ old('content') }}</textarea>
                            @error('content')
                                <p id="content-error" class="mt-1.5 text-meta text-red-700">{{ $message }}</p>
                            @enderror
                        </div>
                        <x-ui.button>
                            <x-heroicon-m-paper-airplane class="size-5 -scale-x-100" aria-hidden="true" />
                            أرسل للمراجعة
                        </x-ui.button>
                    </form>
                </section>
            @elseif ($latest?->status === SubmissionStatus::Pending)
                <x-alert tone="info">تمرينك عند فريق الدورة للمراجعة. سيصلك بريد حين تُكتب ملاحظاته.</x-alert>
            @elseif ($latest?->status === SubmissionStatus::Approved)
                <x-alert>قُبل تمرينك. أحسنت!</x-alert>
            @endif
        </div>

        <aside class="rounded-3xl border border-stone-900/10 bg-white animate-enter [animation-delay:200ms] lg:sticky lg:top-24" aria-labelledby="history-title">
            <h2 id="history-title" class="border-b border-stone-100 px-5 py-4 text-body font-semibold text-ink">سجل التسليمات</h2>
            @forelse ($history as $submission)
                <article class="border-b border-stone-100 px-5 py-4 last:border-b-0">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-meta text-stone-500">{{ $submission->created_at->translatedFormat('j F، H:i') }}</span>
                        <span class="rounded-full px-2.5 py-0.5 text-meta font-medium {{ $pill($submission->status) }}">{{ $submission->status->getLabel() }}</span>
                    </div>
                    @if ($submission->file_path)
                        <a href="{{ route('submissions.file', $submission) }}" class="mt-2 inline-flex items-center gap-1.5 text-secondary font-medium text-brand-700 hover:underline">
                            <x-heroicon-o-paper-clip class="size-4" aria-hidden="true" />
                            الملف المرسل
                        </a>
                    @endif
                    @if ($submission->content)
                        <p class="mt-2 line-clamp-3 whitespace-pre-line text-secondary text-stone-700">{{ $submission->content }}</p>
                    @endif
                    @if ($submission->feedback)
                        <div class="mt-3 rounded-2xl bg-canvas px-4 py-3">
                            <p class="flex items-center gap-1.5 text-meta font-medium text-brand-700">
                                <x-heroicon-s-chat-bubble-left-right class="size-4" aria-hidden="true" />
                                ملاحظات المدرب
                            </p>
                            <p class="mt-1 whitespace-pre-line text-secondary text-stone-800">{{ $submission->feedback }}</p>
                        </div>
                    @endif
                </article>
            @empty
                <p class="px-5 py-6 text-secondary text-stone-600">لم ترسل هذا التمرين بعد.</p>
            @endforelse
        </aside>
    </div>
</x-layouts.app>
