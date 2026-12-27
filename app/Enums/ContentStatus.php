<?php

namespace App\Enums;

enum ContentStatus: string
{
    case Draft = 'draft';
    case Review = 'review';
    case Published = 'published';
    case Rejected = 'rejected';
    case Archived = 'archived';

    /**
     * A question version in one of these states is finished: it can never change again.
     *
     * @return list<self>
     */
    public static function closed(): array
    {
        return [self::Published, self::Rejected];
    }
}
