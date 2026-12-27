<?php

namespace App\Http\Controllers\Admin\Academic;

use App\Http\Controllers\Controller;
use App\Models\Examination;
use Illuminate\View\View;

class OverviewController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.academic.overview', [
            'examinations' => Examination::with(['levels.subjects.chapters' => fn ($query) => $query->withCount('topics')])
                ->orderBy('display_order')->orderBy('id')->get(),
        ]);
    }
}
