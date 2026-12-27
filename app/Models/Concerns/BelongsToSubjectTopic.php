<?php

namespace App\Models\Concerns;

use App\Models\Chapter;
use App\Models\Topic;
use InvalidArgumentException;

/**
 * For models carrying subject_id with an optional chapter_id and topic_id: the database cannot
 * express that the three agree, so it is checked here. A topic fills in its chapter.
 */
trait BelongsToSubjectTopic
{
    protected static function bootBelongsToSubjectTopic(): void
    {
        static::saving(function (self $model): void {
            if (! $model->isDirty(['subject_id', 'chapter_id', 'topic_id'])) {
                return;
            }

            if ($model->topic_id !== null) {
                $model->chapter_id ??= Topic::whereKey($model->topic_id)->value('chapter_id');

                if (! Topic::whereKey($model->topic_id)->where('chapter_id', $model->chapter_id)->exists()) {
                    throw new InvalidArgumentException('The topic does not belong to the selected chapter.');
                }
            }

            if ($model->chapter_id !== null
                && ! Chapter::whereKey($model->chapter_id)->where('subject_id', $model->subject_id)->exists()) {
                throw new InvalidArgumentException('The chapter does not belong to the selected subject.');
            }
        });
    }
}
