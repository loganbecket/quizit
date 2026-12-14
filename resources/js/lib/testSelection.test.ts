import { describe, expect, it } from 'vitest';
import { countTerms, emptySelection, memoGroups } from './testSelection';
import type { PickerData } from './testSelection';

const data: PickerData = {
    course: { id: 1, name: 'Latin' },
    units: [],
    setsWithoutUnit: [
        { id: 1, title: 'Roman life', cards_count: 10, vocabulary_ids: [2] },
    ],
    words: [
        { id: 1, unit_id: null, memo: 'Vocab sheet 10' },
        { id: 2, unit_id: null, memo: 'Vocab sheet 2' },
        { id: 3, unit_id: null, memo: 'Vocab sheet 2' },
        { id: 4, unit_id: null, memo: null },
    ],
};

describe('memoGroups', () => {
    it('groups words by memo in natural order and skips words without one', () => {
        expect(memoGroups(data.words)).toEqual([
            { memo: 'Vocab sheet 2', count: 2 },
            { memo: 'Vocab sheet 10', count: 1 },
        ]);
    });
});

describe('countTerms', () => {
    it('counts a word once when a set and a memo both include it', () => {
        const counts = countTerms(data, {
            ...emptySelection(),
            sets: [1],
            memos: ['Vocab sheet 2'],
        });

        expect(counts).toEqual({ sets: 1, cards: 10, words: 2, total: 12 });
    });

    it('counts everything', () => {
        expect(countTerms(data, { ...emptySelection(), all: true }).total).toBe(
            14,
        );
    });
});
