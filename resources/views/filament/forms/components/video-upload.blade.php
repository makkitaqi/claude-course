@php
    $video = $getVideo();
    $configured = app(\App\Services\CloudflareStream::class)->isConfigured();
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        x-data="streamUpload({
            state: $wire.$entangle(@js($getStatePath())),
            endpoint: @js(route('filament.admin.stream-uploads')),
            csrf: @js(csrf_token()),
        })"
        class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-white/5"
    >
        {{-- الفيديو المرتبط حالياً --}}
        @if ($video)
            <div x-show="status === 'idle'" class="mb-4 flex flex-wrap items-center gap-3 text-sm">
                <x-filament::badge :color="$video->status->getColor()">{{ $video->status->getLabel() }}</x-filament::badge>
                @if ($video->duration_seconds)
                    <span class="text-gray-600 dark:text-gray-300">المدة <bdi dir="ltr">{{ gmdate($video->duration_seconds >= 3600 ? 'G:i:s' : 'i:s', $video->duration_seconds) }}</bdi></span>
                @endif
                <span class="text-xs text-gray-400" dir="ltr">{{ $video->provider_video_id }}</span>
            </div>
        @endif

        @if (! $configured)
            <p class="text-sm text-gray-600 dark:text-gray-300">
                أضف مفاتيح Cloudflare Stream في ملف <bdi dir="ltr">.env</bdi> لتفعيل رفع الفيديو.
            </p>
        @else
            {{-- اختيار الملف --}}
            <div x-show="status === 'idle' || status === 'error'" class="flex flex-wrap items-center gap-3">
                <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white transition-colors duration-200 hover:bg-primary-500 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-primary-600">
                    <x-filament::icon icon="heroicon-m-arrow-up-tray" class="size-5" />
                    <span>{{ $video ? 'استبدال الفيديو' : 'رفع فيديو الدرس' }}</span>
                    <input type="file" accept="video/*" class="sr-only" x-on:change="start($event)" />
                </label>
                <span class="text-xs text-gray-500 dark:text-gray-400">يُرفع إلى Cloudflare مباشرة، والمشغّل لا يتيح التنزيل.</span>
            </div>

            {{-- التقدم --}}
            <div x-show="status === 'uploading'" x-cloak>
                <div class="flex items-center justify-between gap-3 text-sm">
                    <span class="font-medium text-gray-950 dark:text-white">جارٍ رفع <span x-text="fileName"></span></span>
                    <span class="text-gray-600 dark:text-gray-300" dir="ltr" x-text="progress + '%'"></span>
                </div>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10" role="progressbar" aria-label="تقدم الرفع" aria-valuemin="0" aria-valuemax="100" x-bind:aria-valuenow="progress">
                    <div class="h-full origin-right rounded-full bg-primary-600 transition-transform duration-300" x-bind:style="`transform: scaleX(${progress / 100})`"></div>
                </div>
                <div class="mt-3 flex items-center justify-between gap-3">
                    <span class="text-xs text-gray-500 dark:text-gray-400">لا تغلق الصفحة قبل اكتمال الرفع.</span>
                    <button type="button" x-on:click="cancel()" class="text-sm font-medium text-danger-600 hover:underline">إلغاء الرفع</button>
                </div>
            </div>

            <p x-show="status === 'done'" x-cloak class="flex items-center gap-2 text-sm text-success-700 dark:text-success-400">
                <x-filament::icon icon="heroicon-m-check-circle" class="size-5" />
                اكتمل الرفع. احفظ الدرس، وسيجهز الفيديو للمشاهدة خلال دقائق.
            </p>

            <p x-show="status === 'error'" x-cloak class="mt-3 text-sm text-danger-600" role="alert" x-text="error"></p>
        @endif
    </div>
</x-dynamic-component>
