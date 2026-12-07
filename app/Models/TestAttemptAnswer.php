<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One question of a finished test, with a copy of the card's or vocabulary word's term and definition.
 *
 * @property int $id
 * @property int $test_attempt_id
 * @property int|null $card_id
 * @property int|null $vocabulary_word_id
 * @property string $term
 * @property string $definition
 * @property string $question_kind
 * @property bool $correct
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['card_id', 'vocabulary_word_id', 'term', 'definition', 'question_kind', 'correct'])]
class TestAttemptAnswer extends Model
{
    /**
     * The question kinds that a test can include.
     */
    public const KINDS = ['true_false', 'multiple_choice', 'matching', 'written'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'correct' => 'boolean',
        ];
    }

    /**
     * Get the test that the answer belongs to.
     *
     * @return BelongsTo<TestAttempt, $this>
     */
    public function testAttempt(): BelongsTo
    {
        return $this->belongsTo(TestAttempt::class);
    }
}
