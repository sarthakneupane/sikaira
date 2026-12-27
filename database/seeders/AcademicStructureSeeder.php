<?php

namespace Database\Seeders;

use App\Models\Chapter;
use App\Models\Examination;
use App\Models\Subject;
use App\Models\Topic;
use App\Services\Academic\AcademicService;
use Illuminate\Database\Seeder;

/**
 * Subjects, chapters and topics from the syllabus. Run after ExaminationSeeder. Subjects are
 * matched by code, chapters and topics by name under their parent; nothing is overwritten.
 */
class AcademicStructureSeeder extends Seeder
{
    public function run(AcademicService $academic): void
    {
        $syllabus = require database_path('seeders/data/syllabus.php');
        $levels = Examination::where('code', $syllabus['examination']['code'])->firstOrFail()->levels()->pluck('id', 'code');

        foreach ($syllabus['subjects'] as $code => $definition) {
            $level = $levels[$definition['level']];
            $subject = Subject::where('code', $code)->first()
                ?? $academic->save(new Subject, ['code' => $code, 'name' => $definition['name'], 'description' => $definition['description']]);

            $linked = $subject->examLevels()->pluck('exam_levels.id')->all();

            if (! in_array($level, $linked, true)) {
                $academic->save($subject, ['levels' => [...$linked, $level]]);
            }

            foreach (array_values($definition['chapters']) as $position => $chapterDefinition) {
                $chapter = $subject->chapters()->where('name', $chapterDefinition['name'])->first()
                    ?? $academic->save(new Chapter, ['subject_id' => $subject->id, 'name' => $chapterDefinition['name'], 'display_order' => $position + 1]);

                foreach (array_values($chapterDefinition['topics']) as $order => $name) {
                    if (! $chapter->topics()->where('name', $name)->exists()) {
                        $academic->save(new Topic, ['chapter_id' => $chapter->id, 'name' => $name, 'display_order' => $order + 1]);
                    }
                }
            }
        }
    }
}
