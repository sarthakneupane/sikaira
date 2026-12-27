<?php

namespace App\Services\Academic;

use App\Enums\ContentStatus;
use App\Models\LearningMaterial;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Writes learning materials. Only a draft may be changed, so what students read
 * changes only through publication.
 */
class MaterialService
{
    public function __construct(private MaterialFiles $files) {}

    /**
     * @param  array<string, mixed>  $data  validated input: title, description, content, subject_id, chapter_id, topic_id
     */
    public function create(User $author, array $data, ?UploadedFile $file): LearningMaterial
    {
        $material = new LearningMaterial($data);
        $material->slug = $this->slug($material);
        $material->status = ContentStatus::Draft;
        $material->created_by = $author->id;

        if ($file) {
            $material->fill($this->files->store($file));
        }

        $material->save();

        return $material;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(LearningMaterial $material, array $data, ?UploadedFile $file, bool $removeFile = false): void
    {
        $this->requireStatus($material, ContentStatus::Draft, 'Unpublish this material before changing it.');

        $old = $material->file_path;
        $material->fill($data);

        if ($material->isDirty(['title', 'subject_id'])) {
            $material->slug = $this->slug($material);
        }

        if ($file) {
            $material->fill($this->files->store($file));
        } elseif ($removeFile) {
            $material->fill(['file_path' => null, 'file_name' => null, 'file_type' => null, 'file_size' => null]);
        }

        $material->save();

        if ($old !== $material->file_path) {
            $this->files->delete($old);
        }
    }

    public function publish(LearningMaterial $material): void
    {
        $this->requireStatus($material, ContentStatus::Draft, 'Only a draft can be published.');

        if (blank($material->content) && $material->file_path === null) {
            throw ValidationException::withMessages(['status' => 'Add some text or a PDF before publishing.']);
        }

        $material->forceFill(['status' => ContentStatus::Published, 'published_at' => now()])->save();
    }

    public function unpublish(LearningMaterial $material): void
    {
        $this->requireStatus($material, ContentStatus::Published, 'This material is not published.');

        $material->forceFill(['status' => ContentStatus::Draft, 'published_at' => null])->save();
    }

    /**
     * Takes it out of use. The record and file are kept.
     */
    public function archive(LearningMaterial $material): void
    {
        DB::transaction(function () use ($material): void {
            $material->forceFill(['status' => ContentStatus::Draft, 'published_at' => null])->save();
            $material->delete();
        });
    }

    public function restore(LearningMaterial $material): void
    {
        $material->restore();
    }

    private function requireStatus(LearningMaterial $material, ContentStatus $status, string $message): void
    {
        if ($material->trashed() || $material->status !== $status) {
            throw ValidationException::withMessages(['status' => $message]);
        }
    }

    /**
     * Unique within its subject, archived materials included.
     */
    private function slug(LearningMaterial $material): string
    {
        $base = Str::limit(Str::slug($material->title), 200, '') ?: 'material';
        $slug = $base;

        for ($suffix = 2; LearningMaterial::withTrashed()->where('subject_id', $material->subject_id)
            ->where('slug', $slug)->whereKeyNot($material->id ?? 0)->exists(); $suffix++) {
            $slug = "{$base}-{$suffix}";
        }

        return $slug;
    }
}
