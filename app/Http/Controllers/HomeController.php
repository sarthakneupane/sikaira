<?php

namespace App\Http\Controllers;

use App\Models\Examination;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('welcome', [
            'examinations' => Examination::visible()
                ->with(['levels' => fn ($query) => $query->visible()])
                ->orderBy('display_order')->orderBy('id')->get(),
        ]);
    }
}
