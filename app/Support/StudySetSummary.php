<?php

namespace App\Support;

use App\Models\StudySet;
use App\Models\TestAttempt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * The short form of a set that lists and course pages show: title, card count, and last score.
 */
class StudySetSummary
{
    /**
     * Load what a summary needs: the card count and the latest test.
     *
     * @template TQuery of Builder<StudySet>|Relation<StudySet, *, *>
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    public static function query(Builder|Relation $query): Builder|Relation
    {
        return $query
            ->withCount(['cards', 'vocabularyWords'])
            ->with(['testAttempts' => fn ($attempts) => $attempts->limit(1)])
            ->latest('updated_at');
    }

    /**
     * @return array{id: int, title: string, description: string|null, cards_count: int, vocabulary_count: int, last_score: array{id: int, correct_count: int, question_count: int, taken_at: string|null}|null}
     */
    public static function from(StudySet $studySet): array
    {
        /** @var TestAttempt|null $attempt */
        $attempt = $studySet->testAttempts->first();

        return [
            'id' => $studySet->id,
            'title' => $studySet->title,
            'description' => $studySet->description,
            'cards_count' => (int) $studySet->cards_count,
            'vocabulary_count' => (int) $studySet->vocabulary_words_count,
            'last_score' => $attempt === null ? null : [
                'id' => $attempt->id,
                'correct_count' => $attempt->correct_count,
                'question_count' => $attempt->question_count,
                'taken_at' => $attempt->created_at?->toIso8601String(),
            ],
        ];
    }
}
