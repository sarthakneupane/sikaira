<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * The mock exam changed after the person loaded it. Nothing has been saved.
 */
class StaleMockExamException extends RuntimeException implements ShouldntReport
{
    public function __construct()
    {
        parent::__construct('Nothing was done: the mock exam changed after you opened it.');
    }

    /**
     * Back to the page the person was on, keeping what was typed.
     */
    public function render(Request $request): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $this->getMessage()], 409)
            : back()->withInput()->with('conflict', $this->getMessage());
    }
}
