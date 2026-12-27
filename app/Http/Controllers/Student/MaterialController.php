<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\LearningMaterial;
use App\Models\Subject;
use App\Services\Academic\MaterialFiles;
use App\Services\Academic\StudentCatalogue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reading learning materials. Only visible ones exist here; anything else is not found.
 */
class MaterialController extends Controller
{
    public function index(Request $request, StudentCatalogue $catalogue): View
    {
        $number = fn (string $key): int => is_string($request->query($key)) ? (int) $request->query($key) : 0;
        $examinations = $catalogue->examinations()->pluck('name', 'id')->all();
        $examination = array_key_exists($number('examination'), $examinations) ? $number('examination') : null;

        $inExamination = fn (Builder $subject) => $subject->whereHas('examLevels', fn (Builder $level) => $level->visible()->where('examination_id', $examination));
        $subjects = Subject::visible()->when($examination, $inExamination)->orderBy('name')->pluck('name', 'id')->all();
        $subject = array_key_exists($number('subject'), $subjects) ? $number('subject') : null;

        return view('student.materials.index', [
            'materials' => LearningMaterial::visible()->with('subject', 'chapter', 'topic')
                ->when($examination, fn (Builder $query) => $query->whereHas('subject', $inExamination))
                ->when($subject, fn (Builder $query) => $query->where('subject_id', $subject))
                ->latest('published_at')->latest('id')->paginate(20),
            'examinations' => $examinations,
            'subjects' => $subjects,
            'filters' => array_filter(['examination' => $examination, 'subject' => $subject]),
        ]);
    }

    public function show(Request $request, int $material): View
    {
        $material = $this->find($material);

        return view('student.materials.show', [
            'material' => $material,
            'bookmarked' => $request->user()->bookmarks()->where('learning_material_id', $material->id)->exists(),
        ]);
    }

    public function file(Request $request, MaterialFiles $files, int $material): StreamedResponse
    {
        return $files->response($this->find($material), $request->boolean('download'));
    }

    private function find(int $id): LearningMaterial
    {
        return LearningMaterial::visible()->with('subject', 'chapter', 'topic')->findOrFail($id);
    }
}
