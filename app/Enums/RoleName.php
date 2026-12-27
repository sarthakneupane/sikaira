<?php

namespace App\Enums;

enum RoleName: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case ContentManager = 'content_manager';
    case QuestionManager = 'question_manager';
    case Reviewer = 'reviewer';
    case Student = 'student';
}
