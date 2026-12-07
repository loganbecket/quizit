<?php

namespace App\Models;

use App\Support\DeckItem;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A term that a student starred: a card from a set or a vocabulary word.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $card_id
 * @property int|null $vocabulary_word_id
 * @property Carbon|null $created_at
 */
#[Fillable(['user_id', 'card_id', 'vocabulary_word_id'])]
class StarredTerm extends Model
{
    public const UPDATED_AT = null;

    /**
     * Star or unstar a term for a student.
     */
    public static function set(User $user, DeckItem $item, bool $starred): void
    {
        $attributes = [
            'user_id' => $user->id,
            'card_id' => $item->cardId,
            'vocabulary_word_id' => $item->vocabularyWordId,
        ];

        if ($starred) {
            self::firstOrCreate($attributes);
        } else {
            self::where($attributes)->delete();
        }
    }

    /**
     * Get the keys of the items that a student starred, such as ["c12" => true]. Every value is true.
     *
     * @param  iterable<DeckItem>  $items
     * @return array<string, bool>
     */
    public static function keysFor(User $user, iterable $items): array
    {
        $cardIds = [];
        $wordIds = [];

        foreach ($items as $item) {
            if ($item->cardId !== null) {
                $cardIds[] = $item->cardId;
            }

            if ($item->vocabularyWordId !== null) {
                $wordIds[] = $item->vocabularyWordId;
            }
        }

        if ($cardIds === [] && $wordIds === []) {
            return [];
        }

        return self::query()
            ->where('user_id', $user->id)
            ->where(fn ($query) => $query->whereIn('card_id', $cardIds)->orWhereIn('vocabulary_word_id', $wordIds))
            ->get()
            ->mapWithKeys(fn (self $star): array => [($star->card_id !== null ? 'c'.$star->card_id : 'v'.$star->vocabulary_word_id) => true])
            ->all();
    }
}
