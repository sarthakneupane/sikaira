<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_version_id')->constrained()->cascadeOnDelete();
            $table->text('option_text');
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->boolean('is_correct')->default(false);
            $table->timestamps();
            // At most one correct option per version. "Exactly one" is checked before review and publish.
            $table->unsignedTinyInteger('correct_key')->nullable()->virtualAs('case when is_correct = 1 then 1 end');
            $table->unique(['question_version_id', 'correct_key']);
            // Target of the composite foreign key on exam_attempt_answers.
            $table->unique(['id', 'question_version_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_options');
    }
};
