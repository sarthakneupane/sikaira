<?php

namespace App\Services\Examination;

use App\Models\QuestionMedia;
use App\Models\User;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Stores question images on the private disk. Every upload is redrawn, so nothing but pixels
 * survives: no metadata, no location, no hidden payload.
 */
class QuestionImageStore
{
    public const DISK = 'local';

    private const EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function store(UploadedFile $file, User $uploader): QuestionMedia
    {
        $mime = (string) $file->getMimeType();
        $image = isset(self::EXTENSIONS[$mime]) ? @imagecreatefromstring($file->getContent()) : false;

        if (! $image) {
            throw ValidationException::withMessages(['image' => 'This file is not a readable image.']);
        }

        if ($mime === 'image/jpeg') {
            $image = $this->upright($image, $file);
        }

        $contents = $this->encode($image, $mime);
        $path = 'question-media/'.Str::uuid().'.'.self::EXTENSIONS[$mime];
        Storage::disk(self::DISK)->put($path, $contents);

        return QuestionMedia::create([
            'path' => $path,
            'mime_type' => $mime,
            'size' => strlen($contents),
            'width' => imagesx($image),
            'height' => imagesy($image),
            'uploaded_by' => $uploader->id,
        ]);
    }

    /**
     * The file itself. Callers decide who may have it.
     */
    public function response(QuestionMedia $media): StreamedResponse
    {
        return Storage::disk(self::DISK)->response($media->path, null, [
            'Content-Type' => $media->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * Phone photos are often stored sideways with a note saying so. The note is about to be lost.
     */
    private function upright(GdImage $image, UploadedFile $file): GdImage
    {
        $orientation = function_exists('exif_read_data') ? (@exif_read_data($file->getPathname())['Orientation'] ?? 1) : 1;
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;

        return $angle === 0 ? $image : imagerotate($image, $angle, 0);
    }

    private function encode(GdImage $image, string $mime): string
    {
        ob_start();

        if ($mime === 'image/jpeg') {
            imagejpeg($image, null, 90);
        } else {
            imagepalettetotruecolor($image);
            imagealphablending($image, false);
            imagesavealpha($image, true);
            $mime === 'image/png' ? imagepng($image) : imagewebp($image, null, 90);
        }

        return (string) ob_get_clean();
    }
}
