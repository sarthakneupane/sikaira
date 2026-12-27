<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // No referential actions: MySQL rejects them on columns used by a CHECK constraint.
            $table->foreignId('question_id')->nullable()->constrained();
            $table->foreignId('learning_material_id')->nullable()->constrained();
            $table->timestamps();
            $table->unique(['user_id', 'question_id']);
            $table->unique(['user_id', 'learning_material_id']);
        });

        DB::statement('ALTER TABLE bookmarks ADD CONSTRAINT bookmarks_one_target_check
            CHECK ((question_id IS NULL) <> (learning_material_id IS NULL))');
    }

    public function down(): void
    {
        Schema::dropIfExists('bookmarks');
    }
};
