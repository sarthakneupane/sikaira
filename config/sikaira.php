<?php

return [

    /*
    | Used only by AdminSeeder to create the first super admin account.
    */
    'admin' => [
        'name' => env('ADMIN_NAME'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    /*
    | Password of the demo accounts. DevelopmentUserSeeder runs only when APP_ENV is local or testing.
    */
    'demo_password' => env('DEV_SEED_PASSWORD', 'Sikaira-Dev-2026!'),

    /*
    | Students' time zone: what "today" means and how their activity times are shown.
    | Stored times stay in UTC.
    */
    'timezone' => env('SIKAIRA_TIMEZONE', 'Asia/Kathmandu'),

    'materials' => [
        // PHP's upload_max_filesize and post_max_size must allow this too.
        'max_kilobytes' => (int) env('MATERIAL_MAX_KILOBYTES', 10240),
    ],

    'questions' => [
        // Whether the person who wrote a version may also publish it.
        'allow_self_approval' => (bool) env('QUESTION_SELF_APPROVAL', true),
    ],

];
