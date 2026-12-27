<?php

namespace App\Enums;

/**
 * Where a question stands, derived from its versions. Never stored.
 */
enum QuestionState: string
{
    case Draft = 'draft';
    case InReview = 'review';
    case Published = 'published';
    case PublishedWithDraft = 'published_newer';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::InReview => 'In review',
            self::Published => 'Published',
            self::PublishedWithDraft => 'Published with newer draft',
            self::Rejected => 'Rejected',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'slate',
            self::InReview => 'amber',
            self::Published => 'green',
            self::PublishedWithDraft => 'indigo',
            self::Rejected => 'red',
        };
    }
}
