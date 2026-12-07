<?php

namespace App\Models;

use App\Support\ArcadeGame;
use App\Support\StudyDeck;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A finished arcade game on a deck, such as falling words.
 *
 * @property int $id
 * @property int $user_id
 * @property string $scorable_type
 * @property int $scorable_id
 * @property ArcadeGame $game
 * @property int $score
 * @property int $correct
 * @property int $missed
 * @property Carbon|null $created_at
 */
#[Fillable(['user_id', 'scorable_type', 'scorable_id', 'game', 'score', 'correct', 'missed'])]
class ArcadeScore extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'game' => ArcadeGame::class,
        ];
    }

    /**
     * A student's high score in one game on a deck.
     */
    public static function bestFor(User $user, StudyDeck $deck, ArcadeGame $game): ?int
    {
        $best = self::query()
            ->where('user_id', $user->id)
            ->where('scorable_type', $deck->testable->getMorphClass())
            ->where('scorable_id', $deck->testable->getKey())
            ->where('game', $game->value)
            ->max('score');

        return $best === null ? null : (int) $best;
    }
}
