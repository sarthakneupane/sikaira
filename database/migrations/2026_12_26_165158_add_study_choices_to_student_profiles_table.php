<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            // Both are conveniences: deleting the record only forgets the choice.
            $table->foreignId('preferred_exam_level_id')->nullable()->after('date_of_birth')->constrained('exam_levels')->nullOnDelete();
            $table->foreignId('last_topic_id')->nullable()->after('preferred_exam_level_id')->constrained('topics')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('preferred_exam_level_id');
            $table->dropConstrainedForeignId('last_topic_id');
        });
    }
};
