<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LearningMaterialRequest;
use App\Models\LearningMaterial;
use App\Models\Subject;
use App\Services\Academic\MaterialFiles;
use App\Services\Academic\MaterialService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LearningMaterialController extends Controller
{
    private const STATUSES = ['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'];

    public function __construct(private MaterialService $materials) {}

    public function index(Request $request): View
    {
        $text = fn (string $key): string => is_string($request->query($key)) ? trim($request->query($key)) : '';
        $subjects = Subject::orderBy('name')->pluck('name', 'id')->all();

        $filters = array_filter([
            'q' => mb_substr($text('q'), 0, 200),
            'subject' => array_key_exists((int) $text('subject'), $subjects) ? (int) $text('subject') : null,
            'status' => array_key_exists($text('status'), self::STATUSES) ? $text('status') : null,
        ]);

        $status = $filters['status'] ?? null;

        return view('admin.materials.index', [
            'materials' => LearningMaterial::query()
                ->with('subject', 'chapter', 'topic')
                ->when($status === 'archived', fn (Builder $query) => $query->onlyTrashed())
                ->when($status && $status !== 'archived', fn (Builder $query) => $query->where('status', $status))
                ->when(isset($filters['q']), fn (Builder $query) => $query->where('title', 'like', '%'.addcslashes($filters['q'], '%_\\').'%'))
                ->when(isset($filters['subject']), fn (Builder $query) => $query->where('subject_id', $filters['subject']))
                ->orderByDesc('updated_at')->orderByDesc('id')
                ->paginate(15),
            'filters' => $filters,
            'subjects' => $subjects,
            'statuses' => self::STATUSES,
        ]);
    }

    public function create(): View
    {
        return $this->form(null);
    }

    public function store(LearningMaterialRequest $request): RedirectResponse
    {
        $material = $this->materials->create($request->user(), $request->attributesToSave(), $request->file('file'));

        return redirect()->route('admin.learning-materials.show', $material)->with('status', 'Material saved as a draft.');
    }

    public function show(LearningMaterial $material): View
    {
        return view('admin.materials.show', ['material' => $material->load('subject', 'chapter', 'topic', 'creator')]);
    }

    public function edit(LearningMaterial $material): View|RedirectResponse
    {
        if ($material->status->value !== 'draft') {
            return redirect()->route('admin.learning-materials.show', $material)->with('error', 'Unpublish this material before changing it.');
        }

        return $this->form($material);
    }

    public function update(LearningMaterialRequest $request, LearningMaterial $material): RedirectResponse
    {
        $this->materials->update($material, $request->attributesToSave(), $request->file('file'), $request->boolean('remove_file'));

        return redirect()->route('admin.learning-materials.show', $material)->with('status', 'Material saved.');
    }

    public function file(Request $request, LearningMaterial $material, MaterialFiles $files): StreamedResponse
    {
        return $files->response($material, $request->boolean('download'));
    }

    private function form(?LearningMaterial $material): View
    {
        return view('admin.materials.form', [
            'material' => $material,
            'subjects' => Subject::with('chapters.topics')->orderBy('name')->get(),
            'placement' => match (true) {
                $material === null => null,
                $material->topic_id !== null => "topic:{$material->topic_id}",
                $material->chapter_id !== null => "chapter:{$material->chapter_id}",
                default => "subject:{$material->subject_id}",
            },
            'maxMegabytes' => round(LearningMaterialRequest::maxKilobytes() / 1024, 1),
        ]);
    }
}
