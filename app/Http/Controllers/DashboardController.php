<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * لوحة التعلم. في المرحلة 1 تعرض مستويات الدورة فقط؛
     * التقدم وآخر درس وحالة القفل تأتي مع المشغّل والاشتراكات (المرحلتان 2 و3).
     */
    public function __invoke(Request $request): View
    {
        $course = Course::published()
            ->with(['levels' => fn ($q) => $q->withCount(['modules', 'lessons'])])
            ->oldest()
            ->first();

        return view('dashboard', [
            'user' => $request->user(),
            'course' => $course,
        ]);
    }
}
