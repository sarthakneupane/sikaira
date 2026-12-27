<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examination_id')->constrained()->restrictOnDelete();
            // Accent-sensitive: the default collation treats हँस and हस as the same word.
            $table->string('name')->collation('utf8mb4_0900_as_ci');
            $table->string('code', 30)->nullable();
            $table->string('slug');
            $table->text('description')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
            $table->unique(['examination_id', 'slug']);
            $table->unique(['examination_id', 'name']);
            $table->unique(['examination_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_levels');
    }
};
