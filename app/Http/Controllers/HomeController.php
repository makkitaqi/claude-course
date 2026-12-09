<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Services\Checkout;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /**
     * الصفحة الرئيسية: تعريف بالدورة ومنهجها (المستويات والوحدات والدروس) بدون أي فيديو.
     */
    public function __invoke(Checkout $checkout): View
    {
        $course = Course::published()
            ->with([
                'levels.modules.lessons:id,module_id,title,position,is_free_preview',
                'levels.modules.exercises:id,module_id,title',
            ])
            ->oldest()
            ->first();

        $modules = $course?->levels->flatMap->modules ?? collect();

        return view('home', [
            'course' => $course,
            'stats' => [
                'levels' => $course?->levels->count() ?? 0,
                'modules' => $modules->count(),
                'lessons' => $modules->sum(fn ($module) => $module->lessons->count()),
                'exercises' => $modules->sum(fn ($module) => $module->exercises->count()),
            ],
            'previewModule' => $modules->first(),
            'forSale' => $checkout->isForSale($course),
            'subscribed' => $course && auth()->check() && $checkout->hasAccess(auth()->user(), $course),
        ]);
    }
}
