<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreQuestionImageRequest;
use App\Models\QuestionMedia;
use App\Services\Examination\QuestionImageStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuestionMediaController extends Controller
{
    public function store(StoreQuestionImageRequest $request, QuestionImageStore $images): JsonResponse
    {
        $media = $images->store($request->file('image'), $request->user());

        return response()->json(['id' => $media->id, 'url' => $media->url()], 201);
    }

    /**
     * Staff only. An image can give an answer away, so it is never publicly addressable.
     */
    public function show(Request $request, QuestionMedia $media, QuestionImageStore $images): StreamedResponse
    {
        abort_unless($request->user()->can('questions.view') || $media->uploaded_by === $request->user()->id, 403);

        return $images->response($media);
    }
}
