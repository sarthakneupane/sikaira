<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->redefine("case when status not in ('published', 'rejected') then 1 end");
    }

    public function down(): void
    {
        $this->redefine("case when status <> 'published' then 1 end");
    }

    /**
     * The flag keeps a question to one open version. Its expression cannot be altered in place.
     */
    private function redefine(string $expression): void
    {
        Schema::table('question_versions', function (Blueprint $table) {
            $table->dropUnique(['question_id', 'open_flag']);
            $table->dropColumn('open_flag');
        });

        Schema::table('question_versions', function (Blueprint $table) use ($expression) {
            $table->unsignedTinyInteger('open_flag')->nullable()->virtualAs($expression);
            $table->unique(['question_id', 'open_flag']);
        });
    }
};
