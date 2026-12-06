<?php

namespace App\Models;

use Database\Factories\StudySetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['title', 'description'])]
class StudySet extends Model
{
    /** @use HasFactory<StudySetFactory> */
    use HasFactory;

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
     * Get the set's cards in their saved order.
     *
     * @return HasMany<Card, $this>
     */
    public function cards(): HasMany
    {
        return $this->hasMany(Card::class)->orderBy('position');
    }

    /**
     * Get the set's test attempts, newest first.
     *
     * @return HasMany<TestAttempt, $this>
     */
    public function testAttempts(): HasMany
    {
        return $this->hasMany(TestAttempt::class)->latest()->latest('id');
    }

    /**
     * Replace every card in the set with the given cards, in order.
     *
     * @param  array<int, array{term: string, definition: string}>  $cards
     */
    public function replaceCards(array $cards): void
    {
        $this->cards()->delete();

        $this->cards()->createMany(
            collect($cards)->values()->map(fn (array $card, int $index): array => [
                'term' => $card['term'],
                'definition' => $card['definition'],
                'position' => $index + 1,
            ])->all(),
        );
    }
}
