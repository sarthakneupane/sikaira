<?php

namespace App\Services\Academic;

use App\Models\LearningMaterial;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * PDF files of learning materials, on the private disk under random names.
 */
class MaterialFiles
{
    public const DISK = 'local';

    /**
     * @return array{file_path: string, file_name: string, file_type: string, file_size: int}
     */
    public function store(UploadedFile $file): array
    {
        if (! str_starts_with((string) $file->getContent(), '%PDF-')) {
            throw ValidationException::withMessages(['file' => 'This file is not a readable PDF.']);
        }

        $path = 'materials/'.Str::uuid().'.pdf';
        Storage::disk(self::DISK)->put($path, $file->getContent());

        return [
            'file_path' => $path,
            'file_name' => Str::limit($file->getClientOriginalName(), 200, ''),
            'file_type' => 'application/pdf',
            'file_size' => $file->getSize(),
        ];
    }

    public function delete(?string $path): void
    {
        if ($path !== null) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    /**
     * The file itself. Callers decide who may have it.
     */
    public function response(LearningMaterial $material, bool $download): StreamedResponse
    {
        abort_if($material->file_path === null || ! Storage::disk(self::DISK)->exists($material->file_path), 404);

        return Storage::disk(self::DISK)->response($material->file_path, $material->file_name ?? 'material.pdf', [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], $download ? 'attachment' : 'inline');
    }
}
