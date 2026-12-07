<?php

namespace App\Models;

use App\Support\StudyDeck;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A finished game of match on a deck. The time includes a penalty for each mistake.
 *
 * @property int $id
 * @property int $user_id
 * @property string $matchable_type
 * @property int $matchable_id
 * @property int $pair_count
 * @property int $milliseconds
 * @property int $mistakes
 * @property Carbon|null $created_at
 */
#[Fillable(['user_id', 'matchable_type', 'matchable_id', 'pair_count', 'milliseconds', 'mistakes'])]
class MatchGame extends Model
{
    /** The most pairs in one game. */
    public const MAX_PAIRS = 6;

    /** Each wrong pair adds this much to the time. */
    public const PENALTY_MILLISECONDS = 1000;

    public const UPDATED_AT = null;

    /**
     * How many pairs a game on a deck has: six, or fewer for a small deck.
     */
    public static function pairCountFor(StudyDeck $deck): int
    {
        return min(self::MAX_PAIRS, $deck->items->count());
    }

    /**
     * A student's best time on a deck, in milliseconds, for games of one size: by default,
     * the deck's usual size.
     */
    public static function bestFor(User $user, StudyDeck $deck, ?int $pairCount = null): ?int
    {
        $best = self::query()
            ->where('user_id', $user->id)
            ->where('matchable_type', $deck->testable->getMorphClass())
            ->where('matchable_id', $deck->testable->getKey())
            ->where('pair_count', $pairCount ?? self::pairCountFor($deck))
            ->min('milliseconds');

        return $best === null ? null : (int) $best;
    }
}
