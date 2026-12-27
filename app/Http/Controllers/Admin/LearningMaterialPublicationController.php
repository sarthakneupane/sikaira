<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LearningMaterial;
use App\Services\Academic\MaterialService;
use Illuminate\Http\RedirectResponse;

class LearningMaterialPublicationController extends Controller
{
    public function __construct(private MaterialService $materials) {}

    public function store(LearningMaterial $material): RedirectResponse
    {
        $this->materials->publish($material);

        return redirect()->route('admin.learning-materials.show', $material)->with('status', 'Material published.');
    }

    public function destroy(LearningMaterial $material): RedirectResponse
    {
        $this->materials->unpublish($material);

        return redirect()->route('admin.learning-materials.show', $material)->with('status', 'Material unpublished.');
    }
}
