import type { CourseTestSelection, NamedRef } from '@/types';

export type PickerSet = {
    id: number;
    title: string;
    cards_count: number;
    vocabulary_ids: number[];
};

export type PickerUnit = NamedRef & { sets: PickerSet[] };

export type PickerWord = {
    id: number;
    unit_id: number | null;
    memo: string | null;
};

// A course's content, for picking what a test covers.
export type PickerData = {
    course: NamedRef;
    units: PickerUnit[];
    setsWithoutUnit: PickerSet[];
    words: PickerWord[];
};

export function emptySelection(): CourseTestSelection {
    return {
        all: false,
        units: [],
        sets: [],
        vocabulary_units: [],
        vocabulary_without_unit: false,
        memos: [],
        words: [],
    };
}

/**
 * Group the words by memo, such as "Vocab sheet 1" and "Vocab sheet 2", in natural order.
 * Words without a memo are left out.
 */
export function memoGroups(
    words: PickerWord[],
): { memo: string; count: number }[] {
    const counts = new Map<string, number>();
    words.forEach((word) => {
        if (word.memo) {
            counts.set(word.memo, (counts.get(word.memo) ?? 0) + 1);
        }
    });

    return [...counts]
        .map(([memo, count]) => ({ memo, count }))
        .sort((a, b) =>
            a.memo.localeCompare(b.memo, undefined, { numeric: true }),
        );
}

/**
 * Count the terms the way the server will: each card once, and each word once even
 * when a chosen set also includes it.
 */
export function countTerms(
    data: PickerData,
    selection: CourseTestSelection,
): { sets: number; cards: number; words: number; total: number } {
    const chosenSets = [
        ...data.units.flatMap((unit) =>
            unit.sets.filter(
                (set) =>
                    selection.all ||
                    selection.units.includes(unit.id) ||
                    selection.sets.includes(set.id),
            ),
        ),
        ...data.setsWithoutUnit.filter(
            (set) => selection.all || selection.sets.includes(set.id),
        ),
    ];

    const words = new Set<number>();
    chosenSets.forEach((set) =>
        set.vocabulary_ids.forEach((id) => words.add(id)),
    );
    data.words.forEach((word) => {
        const chosen =
            selection.all ||
            selection.words.includes(word.id) ||
            (word.memo !== null && selection.memos.includes(word.memo)) ||
            (word.unit_id === null
                ? selection.vocabulary_without_unit
                : selection.units.includes(word.unit_id) ||
                  selection.vocabulary_units.includes(word.unit_id));

        if (chosen) {
            words.add(word.id);
        }
    });

    const cards = chosenSets.reduce((sum, set) => sum + set.cards_count, 0);

    return {
        sets: chosenSets.length,
        cards,
        words: words.size,
        total: cards + words.size,
    };
}
