<?php

namespace App\Exceptions;

use App\Models\Question;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * The question changed after the editor loaded it. Nothing has been saved.
 */
class StaleQuestionException extends RuntimeException implements ShouldntReport
{
    public function __construct(public readonly Question $question)
    {
        parent::__construct('The question was changed by someone else.');
    }

    public function message(): string
    {
        $who = $this->question->history()->latest('id')->first()?->user->name
            ?? $this->question->latestVersion?->editor?->name ?? 'Someone';

        return "Not saved: {$who} changed this question ".($this->question->updated_at?->diffForHumans() ?? 'recently').'.';
    }

    /**
     * Back to the page the person was on. From the editor this keeps what was typed. The editor still carries the old revision, so it
     * cannot save over the newer one.
     */
    public function render(Request $request): RedirectResponse|JsonResponse
    {
        $message = $request->routeIs('admin.questions.update')
            ? $this->message()
            : 'Nothing was done: the question changed after you opened it. Inspect the latest version, shown now, before deciding.';

        return $request->expectsJson()
            ? response()->json(['message' => $message], 409)
            : back()->withInput()->with('conflict', $message);
    }
}
