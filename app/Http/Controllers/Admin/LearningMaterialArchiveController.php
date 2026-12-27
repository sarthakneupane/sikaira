<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LearningMaterial;
use App\Services\Academic\MaterialService;
use Illuminate\Http\RedirectResponse;

class LearningMaterialArchiveController extends Controller
{
    public function __construct(private MaterialService $materials) {}

    public function store(LearningMaterial $material): RedirectResponse
    {
        $this->materials->archive($material);

        return redirect()->route('admin.learning-materials.show', $material)->with('status', 'Material archived.');
    }

    public function destroy(LearningMaterial $material): RedirectResponse
    {
        $this->materials->restore($material);

        return redirect()->route('admin.learning-materials.show', $material)->with('status', 'Material restored as a draft.');
    }
}
