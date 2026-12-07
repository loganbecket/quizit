<?php

namespace App\Support;

use App\Models\MatchGame;
use App\Models\StudyEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * How far a student has come: how many terms they know in a group of terms, and the
 * times that they studied, for their daily streak.
 */
final class StudyProgress
{
    /** How far back study times go for the streak. */
    public const STREAK_DAYS = 400;

    /**
     * Count terms by level, such as ["new" => 3, "learning" => 2, "familiar" => 1, "known" => 4].
     *
     * @param  array<string, array{score: float, level: string, evidence: float}>  $knowledge  by item key
     * @param  iterable<string>  $keys
     * @return array{new: int, learning: int, familiar: int, known: int}
     */
    public static function counts(array $knowledge, iterable $keys): array
    {
        $levels = [];

        foreach ($keys as $key) {
            $levels[] = $knowledge[$key]['level'] ?? 'new';
        }

        $counts = array_count_values($levels);

        return [
            'new' => $counts['new'] ?? 0,
            'learning' => $counts['learning'] ?? 0,
            'familiar' => $counts['familiar'] ?? 0,
            'known' => $counts['known'] ?? 0,
        ];
    }

    /**
     * The hours in which the student studied, as UTC times such as "2026-12-06T21:00:00Z".
     * The browser turns them into local days, so the streak follows the student's own
     * midnight. Studying means answering a question, sorting a flashcard, or playing match.
     *
     * @return list<string>
     */
    public static function studyHours(User $user): array
    {
        $since = now()->subDays(self::STREAK_DAYS);
        $hour = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m-%dT%H:00:00Z', created_at)"
            : "DATE_FORMAT(created_at, '%Y-%m-%dT%H:00:00Z')";

        $events = StudyEvent::query()
            ->where('user_id', $user->id)
            // Setting a level by hand is not study.
            ->where('source', '!=', 'manual')
            ->where('created_at', '>=', $since)
            ->selectRaw("$hour as hour")
            ->distinct()
            ->pluck('hour');

        $games = MatchGame::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', $since)
            ->selectRaw("$hour as hour")
            ->distinct()
            ->pluck('hour');

        return array_values($events->merge($games)->map(fn ($value): string => (string) $value)->unique()->sort()->all());
    }
}
