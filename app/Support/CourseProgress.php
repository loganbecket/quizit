<?php

namespace App\Support;

use App\Models\Course;

/**
 * The terms that a course covers, for its progress: its vocabulary and the cards in its sets.
 */
final class CourseProgress
{
    /**
     * Get the course's terms by key. The course must have its vocabulary and its sets'
     * cards loaded.
     *
     * @return array<string, DeckItem>
     */
    public static function items(Course $course): array
    {
        $items = [];

        foreach ($course->vocabularyWords as $word) {
            $item = DeckItem::fromWord($word);
            $items[$item->key] = $item;
        }

        foreach ($course->studySets as $studySet) {
            foreach ($studySet->cards as $card) {
                $item = DeckItem::fromCard($card);
                $items[$item->key] = $item;
            }
        }

        return $items;
    }
}
