<?php

namespace App\Console\Commands;

use App\Models\QuestionMedia;
use App\Models\QuestionOption;
use App\Models\QuestionVersion;
use App\Services\Examination\QuestionImageStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneQuestionMedia extends Command
{
    protected $signature = 'questions:prune-media {--hours=24 : Keep uploads newer than this}';

    protected $description = 'Delete uploaded question images that no version uses';

    public function handle(): int
    {
        $unused = QuestionMedia::query()
            ->where('created_at', '<', now()->subHours((int) $this->option('hours')))
            ->whereNotIn('id', QuestionVersion::whereNotNull('question_image_id')->select('question_image_id'))
            ->whereNotIn('id', QuestionOption::whereNotNull('image_id')->select('image_id'))
            ->get();

        foreach ($unused as $media) {
            // The row goes first: its foreign keys refuse if a draft has just started using it.
            $media->delete();
            Storage::disk(QuestionImageStore::DISK)->delete($media->path);
        }

        $this->info("Removed {$unused->count()} unused images.");

        return self::SUCCESS;
    }
}
