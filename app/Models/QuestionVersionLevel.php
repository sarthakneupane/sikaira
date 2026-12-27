<?php

namespace App\Models;

use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Relations\Pivot;
use LogicException;

/**
 * The levels of one version. Locked together with the version once it is closed.
 */
class QuestionVersionLevel extends Pivot
{
    protected $table = 'question_version_levels';

    protected static function booted(): void
    {
        $guard = function (QuestionVersionLevel $link): void {
            $locked = QuestionVersion::whereKey($link->question_version_id)
                ->whereIn('status', ContentStatus::closed())->exists();

            if ($locked) {
                throw new LogicException('Levels of a published or rejected question version cannot be changed.');
            }
        };

        static::saving($guard);
        static::deleting($guard);
    }
}
