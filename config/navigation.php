<?php

/*
| Admin navigation. Each module is an icon in the rail; its items form the contextual sidebar.
| "can" is a permission. It only hides links: routes enforce authorization themselves.
| "match" lists route-name patterns that make a module current.
*/
return [
    'admin' => [
        'overview' => [
            'label' => 'Overview', 'icon' => 'layout-dashboard', 'match' => ['admin.dashboard', 'admin.ui'],
            'items' => [
                ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'can' => 'dashboard.view', 'icon' => 'layout-dashboard'],
            ],
        ],
        'academic' => [
            'label' => 'Academic Management', 'icon' => 'book-open',
            'match' => ['admin.academic.*', 'admin.examinations.*', 'admin.exam-levels.*', 'admin.subjects.*', 'admin.chapters.*', 'admin.topics.*', 'admin.learning-materials.*'],
            'items' => [
                ['label' => 'Overview', 'route' => 'admin.academic.index', 'can' => 'examinations.view', 'icon' => 'network'],
                ['label' => 'Examinations', 'route' => 'admin.examinations.index', 'can' => 'examinations.view', 'icon' => 'graduation-cap'],
                ['label' => 'Levels', 'route' => 'admin.exam-levels.index', 'can' => 'exam_levels.view', 'icon' => 'layers'],
                ['label' => 'Subjects', 'route' => 'admin.subjects.index', 'can' => 'subjects.view', 'icon' => 'book'],
                ['label' => 'Chapters', 'route' => 'admin.chapters.index', 'can' => 'chapters.view', 'icon' => 'bookmark'],
                ['label' => 'Topics', 'route' => 'admin.topics.index', 'can' => 'topics.view', 'icon' => 'list-tree'],
                ['group' => 'Others', 'label' => 'Learning materials', 'route' => 'admin.learning-materials.index', 'can' => 'materials.view', 'icon' => 'file-text'],
            ],
        ],
        'questions' => [
            'label' => 'Question Bank', 'icon' => 'circle-help', 'match' => ['admin.questions.*'],
            'items' => [
                ['label' => 'All Questions', 'route' => 'admin.questions.index', 'can' => 'questions.view', 'icon' => 'list'],
                ['label' => 'Create Question', 'route' => 'admin.questions.create', 'can' => 'questions.create', 'icon' => 'square-pen'],
                ['label' => 'Pending Reviews', 'route' => 'admin.questions.reviews', 'can' => 'questions.review', 'icon' => 'clock'],
                ['label' => 'Published Questions', 'route' => 'admin.questions.published', 'can' => 'questions.view', 'icon' => 'circle-check'],
                ['label' => 'Archived Questions', 'route' => 'admin.questions.archived', 'can' => 'questions.delete', 'icon' => 'archive'],
            ],
        ],
        'exams' => [
            'label' => 'Examination Management', 'icon' => 'clipboard-list', 'match' => ['admin.mock-exams.*', 'admin.results.*'],
            'items' => [
                ['label' => 'Mock Examinations', 'route' => 'admin.mock-exams.index', 'can' => 'mock_exams.view', 'icon' => 'timer'],
                ['label' => 'Create Mock Exam', 'route' => 'admin.mock-exams.create', 'can' => 'mock_exams.create', 'icon' => 'square-pen'],
                ['label' => 'Archived Mock Exams', 'route' => 'admin.mock-exams.archived', 'can' => 'mock_exams.delete', 'icon' => 'archive'],
                ['label' => 'Results', 'route' => 'admin.results.index', 'can' => 'analytics.view', 'icon' => 'chart-column'],
            ],
        ],
        'users' => [
            'label' => 'User Management', 'icon' => 'users', 'match' => ['admin.users.*', 'admin.permissions.*'],
            'items' => [
                ['label' => 'Students', 'route' => 'admin.users.index', 'params' => ['type' => 'students'], 'can' => 'users.view', 'icon' => 'graduation-cap'],
                ['label' => 'Administrators', 'route' => 'admin.users.index', 'params' => ['type' => 'administrators'], 'can' => 'users.view', 'icon' => 'shield'],
                ['label' => 'Roles & Permissions', 'route' => 'admin.permissions.index', 'can' => 'permissions.view', 'icon' => 'key-round'],
            ],
        ],
        'platform' => [
            'label' => 'Platform', 'icon' => 'settings', 'match' => ['admin.website.*', 'admin.announcements.*', 'admin.settings.*'],
            'items' => [
                ['label' => 'Website / CMS', 'route' => 'admin.website.index', 'can' => 'settings.view', 'icon' => 'globe'],
                ['label' => 'Announcements', 'route' => 'admin.announcements.index', 'can' => 'settings.view', 'icon' => 'megaphone'],
                ['label' => 'Settings', 'route' => 'admin.settings.index', 'can' => 'settings.view', 'icon' => 'settings'],
            ],
        ],
    ],
    // Students: each module is a tab. Profile lives in the account menu.
    'student' => [
        'home' => [
            'label' => 'Home', 'icon' => 'house', 'match' => ['student.dashboard'],
            'items' => [
                ['label' => 'Dashboard', 'route' => 'student.dashboard', 'can' => 'learning.view'],
            ],
        ],
        'study' => [
            'label' => 'Study', 'icon' => 'book-open', 'match' => ['student.examination', 'student.examination.*', 'student.examinations.*', 'student.subjects.*', 'student.topics.*', 'student.learning-materials.*'],
            'items' => [
                ['label' => 'My examination', 'route' => 'student.examination', 'can' => 'learning.view'],
                ['label' => 'Examinations', 'route' => 'student.examinations.index', 'can' => 'learning.view'],
                ['label' => 'Subjects', 'route' => 'student.subjects.index', 'can' => 'learning.view'],
                ['label' => 'Learning materials', 'route' => 'student.learning-materials.index', 'can' => 'learning.view'],
            ],
        ],
        'practice' => [
            'label' => 'Practice', 'icon' => 'circle-help', 'match' => ['student.practice.*', 'student.mock-exams.*'],
            'items' => [
                ['label' => 'Practice', 'route' => 'student.practice.index', 'can' => 'practice.attempt'],
                ['label' => 'Mock examinations', 'route' => 'student.mock-exams.index', 'can' => 'exams.attempt'],
            ],
        ],
        'saved' => [
            'label' => 'Saved', 'icon' => 'bookmark', 'match' => ['student.bookmarks.*', 'student.progress.*'],
            'items' => [
                ['label' => 'Bookmarks', 'route' => 'student.bookmarks.index', 'can' => 'bookmarks.manage'],
                ['label' => 'Progress', 'route' => 'student.progress.index', 'can' => 'learning.view'],
            ],
        ],
    ],
];
