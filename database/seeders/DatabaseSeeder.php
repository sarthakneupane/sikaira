<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database. Demo accounts and content are added only on a local machine.
     */
    public function run(): void
    {
        $demo = app()->environment('local');

        $this->call([
            RolesAndPermissionsSeeder::class,
            ExaminationSeeder::class,
            AcademicStructureSeeder::class,
            ...($demo ? [DevelopmentUserSeeder::class] : []),
            AdminSeeder::class,
            ...($demo ? [
                QuestionTagSeeder::class,
                QuestionBankSeeder::class,
                QuestionWorkflowSeeder::class,
                MockExamSeeder::class,
            ] : []),
        ]);
    }
}
