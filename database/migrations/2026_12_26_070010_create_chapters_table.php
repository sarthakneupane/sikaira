<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chapters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            // Accent-sensitive: the default collation treats हँस and हस as the same word.
            $table->string('name')->collation('utf8mb4_0900_as_ci');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->unique(['subject_id', 'slug']);
            $table->unique(['subject_id', 'name']);
            $table->index(['subject_id', 'display_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chapters');
    }
};
