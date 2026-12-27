<?php

namespace App\Enums;

/**
 * What can be recorded in a question's history.
 */
enum QuestionAction: string
{
    case DraftCreated = 'draft_created';
    case DraftSaved = 'draft_saved';
    case Submitted = 'submitted';
    case SentBack = 'sent_back';
    case Rejected = 'rejected';
    case Published = 'published';
    case Archived = 'archived';
    case Restored = 'restored';

    public function label(): string
    {
        return match ($this) {
            self::DraftCreated => 'Draft created',
            self::DraftSaved => 'Draft saved',
            self::Submitted => 'Submitted for review',
            self::SentBack => 'Sent back',
            self::Rejected => 'Rejected',
            self::Published => 'Published',
            self::Archived => 'Archived',
            self::Restored => 'Restored',
        };
    }
}
