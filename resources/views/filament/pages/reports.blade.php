@php
    $levels = $this->levelCompletion();
    $drops = $this->dropOff();
    $pct = fn (int $part, int $whole): string => $whole > 0 ? round($part / $whole * 100).'٪' : '—';
@endphp
<x-filament-panels::page>
    <x-filament::section heading="إكمال المستويات" description="المستوى مكتمل عند إكمال كل دروسه وقبول كل تمارينه.">
        @if ($levels->sum('students') === 0)
            <p class="text-sm text-gray-500">لا يوجد مشتركون بعد.</p>
        @else
            <div class="-mx-6 -mb-6 overflow-x-auto">
                <table class="w-full text-start text-sm">
                    <thead class="border-y border-gray-200 bg-gray-50 text-gray-600 dark:border-white/10 dark:bg-white/5 dark:text-gray-300">
                        <tr>
                            <th class="px-6 py-3 text-start font-medium">المستوى</th>
                            <th class="px-4 py-3 text-start font-medium">المشتركون</th>
                            <th class="px-4 py-3 text-start font-medium">بدؤوا</th>
                            <th class="px-4 py-3 text-start font-medium">أكملوا الدروس</th>
                            <th class="px-4 py-3 text-start font-medium">أكملوا المستوى</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($levels as $row)
                            <tr>
                                <td class="px-6 py-3 font-medium text-gray-950 dark:text-white">{{ $row['title'] }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ $row['students'] }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ $row['started'] }} <span class="text-gray-400">({{ $pct($row['started'], $row['students']) }})</span></td>
                                <td class="px-4 py-3 tabular-nums">{{ $row['lessons'] }} <span class="text-gray-400">({{ $pct($row['lessons'], $row['students']) }})</span></td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="h-2 w-24 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                                            <div class="h-full rounded-full bg-primary-600" style="width: {{ $row['students'] ? round($row['complete'] / $row['students'] * 100) : 0 }}%"></div>
                                        </div>
                                        <span class="tabular-nums">{{ $row['complete'] }} ({{ $pct($row['complete'], $row['students']) }})</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>

    <x-filament::section heading="أكثر الدروس تسرباً" description="عدد من أكمل الدرس السابق ثم لم يكمل هذا الدرس. ابدأ تحسين الدورة من هنا.">
        @if ($drops->isEmpty())
            <p class="text-sm text-gray-500">لا توجد بيانات كافية بعد.</p>
        @else
            <div class="-mx-6 -mb-6 overflow-x-auto">
                <table class="w-full text-start text-sm">
                    <thead class="border-y border-gray-200 bg-gray-50 text-gray-600 dark:border-white/10 dark:bg-white/5 dark:text-gray-300">
                        <tr>
                            <th class="px-6 py-3 text-start font-medium">الدرس</th>
                            <th class="px-4 py-3 text-start font-medium">أكملوه</th>
                            <th class="px-4 py-3 text-start font-medium">توقفوا عنده</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($drops as $row)
                            <tr>
                                <td class="px-6 py-3">
                                    <p class="font-medium text-gray-950 dark:text-white">{{ $row['title'] }}</p>
                                    <p class="text-xs text-gray-500">{{ $row['where'] }}</p>
                                </td>
                                <td class="px-4 py-3 tabular-nums">{{ $row['done'] }}</td>
                                <td class="px-4 py-3 tabular-nums font-medium text-danger-600">{{ $row['stopped'] }} <span class="font-normal text-gray-400">من {{ $row['before'] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
