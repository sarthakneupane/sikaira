<?php

namespace Database\Seeders;

use App\Models\Examination;
use App\Models\ExamLevel;
use App\Services\Academic\AcademicService;
use Illuminate\Database\Seeder;

/**
 * The examination and its levels. Records are only created when missing, so names and
 * descriptions edited by an administrator are left alone.
 */
class ExaminationSeeder extends Seeder
{
    public function run(AcademicService $academic): void
    {
        $syllabus = require database_path('seeders/data/syllabus.php');

        $examination = Examination::where('code', $syllabus['examination']['code'])->first()
            ?? $academic->save(new Examination, $syllabus['examination']);

        foreach ($syllabus['levels'] as $code => $level) {
            if (! $examination->levels()->where('code', $code)->exists()) {
                $academic->save(new ExamLevel, ['examination_id' => $examination->id, 'code' => $code] + $level);
            }
        }
    }
}
