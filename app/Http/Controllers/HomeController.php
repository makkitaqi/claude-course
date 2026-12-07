<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /**
     * الصفحة الرئيسية: منهج الدورة (المستويات والوحدات) بدون أي فيديو.
     */
    public function __invoke(): View
    {
        $course = Course::published()
            ->with(['levels.modules' => fn ($q) => $q->withCount('lessons')->with('exercises:id,module_id,title')])
            ->oldest()
            ->first();

        return view('home', ['course' => $course]);
    }
}
