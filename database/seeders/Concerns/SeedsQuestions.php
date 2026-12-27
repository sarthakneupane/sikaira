<?php

namespace Database\Seeders\Concerns;

use App\Enums\Difficulty;
use App\Enums\QuestionType;
use App\Models\ExamLevel;
use App\Models\Question;
use App\Models\QuestionVersion;
use App\Models\Subject;
use App\Models\User;

/**
 * Turns a row of the question data files into what QuestionService accepts, and finds
 * a row that was seeded before.
 *
 * A row is: [chapter.topic, difficulty, [ne, en] question, four options with the correct
 * one first, [ne, en] explanation, tags]. A plain string option is a number or symbol
 * that reads the same in both languages.
 */
trait SeedsQuestions
{
    private const DIGITS = ['०', '१', '२', '३', '४', '५', '६', '७', '८', '९'];

    /** @var array<string, array{subject_id: int, chapter_id: int, topic_id: int, level_ids: list<int>}> */
    private array $placements = [];

    /**
     * Questions have no code column, so the wording identifies them. Every version is searched,
     * so a published question is still recognised after someone has revised it.
     *
     * @param  array<int, mixed>  $row
     */
    private function findQuestion(array $row): ?Question
    {
        [$ne, $en] = $row[2];

        $version = QuestionVersion::where('question_text_en', $en)->orWhere('question_text_ne', $ne)->first();

        return $version ? Question::withTrashed()->find($version->question_id) : null;
    }

    /**
     * @param  array<int, mixed>  $row
     * @return array<string, mixed>
     */
    private function payload(string $subjectCode, array $row): array
    {
        [$path, $difficulty, $text, $options, $explanation, $tags] = $row;

        return $this->placement($subjectCode, $path) + [
            'question_type' => QuestionType::SingleChoice->value,
            'question_text_ne' => $text[0],
            'question_text_en' => $text[1],
            'explanation_ne' => $explanation[0] ?? null,
            'explanation_en' => $explanation[1] ?? null,
            'difficulty' => Difficulty::from($difficulty)->value,
            // Stage I: 2 marks a question, 20% of that deducted for a wrong answer.
            'marks' => 2,
            'negative_marks' => 0.4,
            'options' => $this->options($options, $text[1]),
            'tags' => $tags,
        ];
    }

    /**
     * Places the correct option in a position derived from the wording, so it varies between
     * questions but is the same on every run.
     *
     * @param  list<array{0: string, 1: string}|string>  $options  correct one first
     * @return list<array<string, mixed>>
     */
    private function options(array $options, string $seed): array
    {
        $options = array_map(fn (array|string $option, int $index): array => [
            'option_text_ne' => is_array($option) ? $option[0] : str_replace(range(0, 9), self::DIGITS, $option),
            'option_text_en' => is_array($option) ? $option[1] : $option,
            'is_correct' => $index === 0,
        ], $options, array_keys($options));

        if (count($options) > 1) {
            $correct = array_shift($options);
            array_splice($options, crc32($seed) % (count($options) + 1), 0, [$correct]);
        }

        return $options;
    }

    /**
     * @return array{subject_id: int, chapter_id: int, topic_id: int, level_ids: list<int>}
     */
    private function placement(string $subjectCode, string $path): array
    {
        return $this->placements["{$subjectCode}.{$path}"] ??= (function () use ($subjectCode, $path): array {
            $syllabus = require database_path('seeders/data/syllabus.php');
            [$chapterKey, $topicKey] = explode('.', $path);
            $definition = $syllabus['subjects'][$subjectCode];

            $subject = Subject::where('code', $subjectCode)->firstOrFail();
            $chapter = $subject->chapters()->where('name', $definition['chapters'][$chapterKey]['name'])->firstOrFail();
            $topic = $chapter->topics()->where('name', $definition['chapters'][$chapterKey]['topics'][$topicKey])->firstOrFail();
            $level = ExamLevel::where('code', $definition['level'])
                ->whereRelation('examination', 'code', $syllabus['examination']['code'])->firstOrFail();

            return ['subject_id' => $subject->id, 'chapter_id' => $chapter->id, 'topic_id' => $topic->id, 'level_ids' => [$level->id]];
        })();
    }

    /**
     * The demo account that plays a part in the workflow. An account that merely has the
     * address, without the role, is not used.
     */
    private function demoUser(string $email, string $role): User
    {
        return User::role($role)->where('email', $email)->firstOrFail();
    }
}
