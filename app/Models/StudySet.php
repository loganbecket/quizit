<?php

namespace App\Models;

use Database\Factories\StudySetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $course_id
 * @property int|null $unit_id
 * @property string $title
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['title', 'description', 'course_id', 'unit_id'])]
class StudySet extends Model
{
    /** @use HasFactory<StudySetFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::deleting(fn (StudySet $studySet) => $studySet->testAttempts()->delete());
    }

    /**
     * Get the user who owns the set.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the course that the set belongs to, if any.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Get the unit that the set belongs to, if any.
     *
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * Get the set's cards in their saved order.
     *
     * @return HasMany<Card, $this>
     */
    public function cards(): HasMany
    {
        return $this->hasMany(Card::class)->orderBy('position');
    }

    /**
     * Get the words from the course's vocabulary that the set includes.
     *
     * @return BelongsToMany<VocabularyWord, $this>
     */
    public function vocabularyWords(): BelongsToMany
    {
        return $this->belongsToMany(VocabularyWord::class)->orderBy('vocabulary_words.id');
    }

    /**
     * Get the set's test attempts, newest first.
     *
     * @return MorphMany<TestAttempt, $this>
     */
    public function testAttempts(): MorphMany
    {
        return $this->morphMany(TestAttempt::class, 'testable')->latest()->latest('id');
    }

    /**
     * Replace every card in the set with the given cards, in order.
     *
     * @param  array<int, array{term: string, definition: string}>  $cards
     */
    public function replaceCards(array $cards): void
    {
        // A card that keeps its term keeps its row, so its study history and star stay with it.
        $existing = $this->cards()->orderBy('position')->get()
            ->groupBy(fn (Card $card): string => mb_strtolower(trim($card->term)));
        $kept = [];

        foreach (array_values($cards) as $index => $card) {
            $match = $existing->get(mb_strtolower(trim($card['term'])))?->first(fn (Card $candidate): bool => ! in_array($candidate->id, $kept, true));
            $attributes = ['term' => $card['term'], 'definition' => $card['definition'], 'position' => $index + 1];

            if ($match !== null) {
                $match->update($attributes);
                $kept[] = $match->id;
            } else {
                $kept[] = $this->cards()->create($attributes)->id;
            }
        }

        $this->cards()->whereNotIn('id', $kept)->delete();
    }
}
