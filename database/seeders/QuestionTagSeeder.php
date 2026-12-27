<?php

namespace Database\Seeders;

use App\Models\QuestionTag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class QuestionTagSeeder extends Seeder
{
    public const TAGS = [
        'Astronomy', 'World Geography', 'Nepal Geography', 'World History', 'Nepal History',
        'Constitution', 'Public Administration', 'Culture and Society', 'Economy', 'Science',
        'Health', 'Environment', 'International Organizations', 'Current Affairs',
        'Mathematics', 'Logical Reasoning', 'Verbal Reasoning', 'Non-verbal Reasoning',
        'Workflow Demo',
    ];

    public function run(): void
    {
        foreach (self::TAGS as $name) {
            // The same slug QuestionService gives a Latin tag name, so both find one record.
            QuestionTag::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
        }
    }
}
