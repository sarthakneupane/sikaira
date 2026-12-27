<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            // Accent-sensitive: the default collation treats हँस and हस as the same word.
            $table->string('name')->collation('utf8mb4_0900_as_ci');
            $table->string('code', 30)->nullable()->unique();
            $table->string('slug');
            $table->text('description')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
            $table->unique('slug');
            $table->unique('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subjects');
    }
};
