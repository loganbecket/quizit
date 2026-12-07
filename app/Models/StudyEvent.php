<?php

namespace App\Models;

use App\Support\DeckItem;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One time a student showed whether they know a term. See App\Support\TermKnowledge for
 * how these add up.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $card_id
 * @property int|null $vocabulary_word_id
 * @property string $source
 * @property string|null $question_kind
 * @property bool $correct
 * @property string|null $level
 * @property Carbon|null $created_at
 */
#[Fillable(['user_id', 'card_id', 'vocabulary_word_id', 'source', 'question_kind', 'correct', 'level'])]
class StudyEvent extends Model
{
    public const SOURCES = ['test', 'learn', 'flashcards', 'manual'];

    public const UPDATED_AT = null;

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
     * Record how a student did on a term.
     */
    public static function record(User $user, DeckItem $item, string $source, ?string $questionKind, bool $correct): self
    {
        return self::create([
            'user_id' => $user->id,
            'card_id' => $item->cardId,
            'vocabulary_word_id' => $item->vocabularyWordId,
            'source' => $source,
            'question_kind' => $questionKind,
            'correct' => $correct,
        ]);
    }

    /**
     * Get the student.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
