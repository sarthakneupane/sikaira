<?php

namespace App\Http\Controllers\Admin\Academic;

use App\Enums\ActiveStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Academic\AcademicRequest;
use App\Services\Academic\AcademicService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The listing, form and delete screens shared by the academic modules.
 */
abstract class AcademicController extends Controller
{
    private const PAGE_SIZES = [8, 16, 24];

    public function __construct(protected AcademicService $academic) {}

    /** @return class-string<Model> */
    abstract protected function model(): string;

    /** Route segment, e.g. "exam-levels". */
    abstract protected function uri(): string;

    /** @return array{0: string, 1: string} singular and plural names */
    abstract protected function names(): array;

    /** @return Builder<Model> ordered and eager loaded */
    abstract protected function query(?int $parent): Builder;

    /** @return array<string, callable(Model): (string|int|null)> */
    abstract protected function columns(): array;

    /**
     * What a grid card shows besides the name.
     *
     * @return array{pill: string, seed: int, meta: ?string, count: ?int, unit: ?string}
     */
    abstract protected function card(Model $record): array;

    abstract protected function icon(): string;

    /** @return list<array<string, mixed>> */
    abstract protected function fields(?Model $record, ?int $parent): array;

    /** Query parameter that filters by parent, e.g. "subject". */
    protected function parentFilter(): ?string
    {
        return null;
    }

    /** @return array<int, string> */
    protected function parentOptions(): array
    {
        return [];
    }

    /** @return list<array{0: string, 1: ?string}> ancestors of the filtered list */
    protected function trail(int $parent): array
    {
        return [];
    }

    /** Where a record's name leads: its children. */
    protected function childUrl(Model $record): ?string
    {
        return null;
    }

    /** @return array<string, int> list filter that shows this record */
    protected function listParameters(Model $record): array
    {
        return [];
    }

    protected function searchesCode(): bool
    {
        return true;
    }

    /** Whether up and down buttons make sense for this view. */
    protected function canReorder(?int $parent): bool
    {
        return $this->parentFilter() === null || $parent !== null;
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', $this->model());

        $search = trim((string) $request->query('q'));
        $status = ActiveStatus::tryFrom((string) $request->query('status'));
        $filter = $this->parentFilter();
        $parent = $filter ? ($request->integer($filter) ?: null) : null;
        $table = (new ($this->model()))->getTable();
        $like = '%'.addcslashes($search, '%_\\').'%';

        $perPage = in_array($request->integer('per_page'), self::PAGE_SIZES, true) ? $request->integer('per_page') : self::PAGE_SIZES[0];

        if (in_array($request->query('view'), ['grid', 'list'], true)) {
            $request->session()->put('academic_view', $request->query('view'));
        }

        $records = $this->query($parent)
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where("{$table}.name", 'like', $like)
                ->when($this->searchesCode(), fn (Builder $query) => $query->orWhere("{$table}.code", 'like', $like))))
            ->when($status, fn (Builder $query) => $query->where("{$table}.status", $status))
            ->paginate($perPage);

        return view('admin.academic.index', [
            'records' => $records,
            'view' => $request->session()->get('academic_view', 'grid'),
            'pageSizes' => self::PAGE_SIZES,
            'card' => $this->card(...),
            'icon' => $this->icon(),
            'model' => $this->model(),
            'uri' => $this->uri(),
            'singular' => $this->names()[0],
            'plural' => $this->names()[1],
            'columns' => $this->columns(),
            'childUrl' => $this->childUrl(...),
            'filter' => $filter,
            'parent' => $parent,
            'parentOptions' => $this->parentOptions(),
            'trail' => $parent ? $this->trail($parent) : [],
            'reorder' => $search === '' && $status === null && $this->canReorder($parent),
            'filtered' => $search !== '' || $status !== null || $parent !== null,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', $this->model());

        return $this->form(null, $request->integer((string) $this->parentFilter()) ?: null);
    }

    public function edit(int $id): View
    {
        $record = $this->model()::findOrFail($id);
        Gate::authorize('update', $record);

        return $this->form($record, null);
    }

    public function destroy(int $id): RedirectResponse
    {
        $record = $this->model()::findOrFail($id);
        Gate::authorize('delete', $record);

        $problem = $this->academic->delete($record);

        return $problem
            ? back()->with('error', $problem)
            : back()->with('status', ucfirst($this->names()[0]).' deleted.');
    }

    public function move(Request $request, int $id): RedirectResponse
    {
        $record = $this->model()::findOrFail($id);
        Gate::authorize('update', $record);

        $this->reorder($request, $record, $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]])['direction']);

        return back();
    }

    protected function reorder(Request $request, Model $record, string $direction): void
    {
        $this->academic->move($record, $direction);
    }

    protected function persist(AcademicRequest $request): RedirectResponse
    {
        $record = $this->academic->save($request->record() ?? new ($this->model()), $request->validated());
        $verb = $record->wasRecentlyCreated ? 'created' : 'updated';

        return redirect()->route("admin.{$this->uri()}.index", $this->listParameters($record))
            ->with('status', ucfirst($this->names()[0])." {$verb}.");
    }

    private function form(?Model $record, ?int $parent): View
    {
        return view('admin.academic.form', [
            'record' => $record,
            'uri' => $this->uri(),
            'singular' => $this->names()[0],
            'fields' => $this->fields($record, $parent),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function textField(string $name, string $label, ?Model $record, ?string $hint = null, string $type = 'text'): array
    {
        return ['type' => $type, 'name' => $name, 'label' => $label, 'value' => $record?->getAttribute($name), 'hint' => $hint];
    }

    /**
     * @param  array<int|string, string>  $options
     * @return array<string, mixed>
     */
    protected function selectField(string $name, string $label, array $options, mixed $value, ?string $placeholder = null): array
    {
        return ['type' => 'select', 'name' => $name, 'label' => $label, 'options' => $options, 'value' => $value, 'placeholder' => $placeholder];
    }

    /**
     * @return array<string, mixed>
     */
    protected function statusField(?Model $record): array
    {
        return $this->selectField('status', 'Status', ['active' => 'Active', 'inactive' => 'Inactive'], $record?->status->value ?? 'active');
    }
}
