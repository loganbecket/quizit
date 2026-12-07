<?php

namespace App\Support;

use App\Models\StudyEvent;
use App\Models\User;

/**
 * How well a student knows each term, from 0 (not at all) to 1 (completely).
 *
 * Every study event moves the score, but by different amounts:
 *
 * - A miss always counts fully, wherever it happens.
 * - A right answer counts less when it could be a guess: a true/false answer counts much
 *   less than a typed one. So one lucky guess cannot outweigh a miss.
 * - Sorting a flashcard into "know it" is the student's own claim, so it counts least.
 * - Older events fade, so recent work matters most, but nothing is ever forgotten outright.
 *
 * The score starts at one half and is a weighted share of right answers:
 * (0.5 + right) / (1 + all). A term is known only once the score is high and there is
 * enough evidence behind it.
 */
final class TermKnowledge
{
    /** How much each older event keeps of its weight when a newer one arrives. */
    public const DECAY = 0.8;

    /** How much a right answer counts, by question kind. A miss always counts 1. */
    public const CORRECT_WEIGHTS = [
        'true_false' => 0.4,
        'matching' => 0.6,
        'multiple_choice' => 0.7,
        'written' => 1.0,
    ];

    public const FLASHCARD_KNOWN_WEIGHT = 0.3;

    public const FLASHCARD_LEARNING_WEIGHT = 0.6;

    /** A term is known at this score, once the evidence weighs at least KNOWN_EVIDENCE. */
    public const KNOWN_SCORE = 0.8;

    public const KNOWN_EVIDENCE = 2.0;

    /** Below this score, a term is still being learned. */
    public const LEARNING_SCORE = 0.55;

    public const LEVELS = ['new', 'learning', 'familiar', 'known'];

    /**
     * Where a term starts when the student sets its level by hand, as [right, all]. Each
     * one lands in the middle of its level: one typed miss takes "known" to "familiar".
     */
    public const MANUAL_START = [
        'new' => [0.0, 0.0],
        'learning' => [0.0, 1.0],
        'familiar' => [1.0, 1.0],
        'known' => [3.0, 3.0],
    ];

    public static function weight(string $source, ?string $questionKind, bool $correct): float
    {
        if ($source === 'flashcards') {
            return $correct ? self::FLASHCARD_KNOWN_WEIGHT : self::FLASHCARD_LEARNING_WEIGHT;
        }

        return $correct ? (self::CORRECT_WEIGHTS[$questionKind ?? 'written'] ?? 1.0) : 1.0;
    }

    /**
     * Score events for one term, oldest first.
     *
     * @param  iterable<StudyEvent>  $events
     * @return array{score: float, level: string, evidence: float}
     */
    public static function fromEvents(iterable $events): array
    {
        $right = 0.0;
        $all = 0.0;

        foreach ($events as $event) {
            // Setting a level by hand starts the term over at that level. Later answers
            // still move it, so a miss on a test still counts against a term set to known.
            if ($event->source === 'manual') {
                [$right, $all] = self::MANUAL_START[$event->level] ?? [0.0, 0.0];

                continue;
            }

            $weight = self::weight($event->source, $event->question_kind, $event->correct);
            $right = $right * self::DECAY + ($event->correct ? $weight : 0.0);
            $all = $all * self::DECAY + $weight;
        }

        $score = (0.5 + $right) / (1 + $all);

        return [
            'score' => round($score, 3),
            'level' => self::level($score, $all),
            'evidence' => round($all, 3),
        ];
    }

    /**
     * Name a score for display: new, learning, familiar, or known.
     */
    public static function level(float $score, float $evidence): string
    {
        return match (true) {
            $evidence === 0.0 => 'new',
            $score >= self::KNOWN_SCORE && $evidence >= self::KNOWN_EVIDENCE => 'known',
            $score >= self::LEARNING_SCORE => 'familiar',
            default => 'learning',
        };
    }

    /**
     * Score every item in a list for a student. Items without any events are new.
     *
     * @param  iterable<DeckItem>  $items
     * @return array<string, array{score: float, level: string, evidence: float}>
     */
    public static function forItems(User $user, iterable $items): array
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

        $events = StudyEvent::query()
            ->where('user_id', $user->id)
            ->where(fn ($query) => $query->whereIn('card_id', $cardIds)->orWhereIn('vocabulary_word_id', $wordIds))
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->groupBy(fn (StudyEvent $event): string => $event->card_id !== null ? 'c'.$event->card_id : 'v'.$event->vocabulary_word_id);

        $knowledge = [];

        foreach ($items as $item) {
            $knowledge[$item->key] = self::fromEvents($events->get($item->key, []));
        }

        return $knowledge;
    }
}
