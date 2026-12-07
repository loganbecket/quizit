import { describe, expect, it } from 'vitest';
import {
    detectSeparators,
    focusWeight,
    parseCards,
    pickFocused,
} from '@/lib/study';
import type { DeckCard, KnowledgeLevel } from '@/types';

describe('detectSeparators', () => {
    it('detects tabs from a spreadsheet or table copy', () => {
        expect(
            detectSeparators('Stola\tA dress for women\nPalla\tA shawl'),
        ).toEqual({
            cardSeparator: 'tab',
            lineSeparator: 'newline',
        });
    });

    it('prefers a dash over commas inside the definitions', () => {
        expect(
            detectSeparators(
                'Spartacus - A gladiator, who rebelled\nApollo - God of the sun, archer',
            ).cardSeparator,
        ).toBe('dash');
    });

    it('detects en and em dashes', () => {
        expect(
            detectSeparators('Stola – A dress\nPalla — A shawl').cardSeparator,
        ).toBe('dash');
    });

    it('detects commas when nothing else splits the lines', () => {
        expect(
            detectSeparators('Stola, A dress\nPalla, A shawl').cardSeparator,
        ).toBe('comma');
    });

    it('uses the separator that splits the most cards', () => {
        expect(
            detectSeparators(
                'Stola, A dress\nPalla, A shawl\nTunica - An undershirt',
            ).cardSeparator,
        ).toBe('comma');
    });

    it('treats one line with semicolons as one card per semicolon', () => {
        expect(detectSeparators('Stola - A dress; Palla - A shawl')).toEqual({
            cardSeparator: 'dash',
            lineSeparator: 'semicolon',
        });
    });

    it('keeps one card per line when lines also contain semicolons', () => {
        expect(
            detectSeparators(
                'Ares\tGod of war; armor\nHera\tQueen of the gods; peacock',
            ).lineSeparator,
        ).toBe('newline');
    });

    it('falls back to tab and new line for text it cannot split', () => {
        expect(detectSeparators('Stola\nPalla')).toEqual({
            cardSeparator: 'tab',
            lineSeparator: 'newline',
        });
        expect(detectSeparators('')).toEqual({
            cardSeparator: 'tab',
            lineSeparator: 'newline',
        });
    });

    it('produces the cards that parseCards expects', () => {
        const text = 'Stola - A dress, for women\n\nPalla - A shawl';
        const { cardSeparator, lineSeparator } = detectSeparators(text);

        expect(parseCards(text, cardSeparator, lineSeparator)).toEqual([
            { term: 'Stola', definition: 'A dress, for women' },
            { term: 'Palla', definition: 'A shawl' },
        ]);
    });
});

function card(id: string, score: number, level: KnowledgeLevel): DeckCard {
    return {
        id,
        term: id,
        definition: id,
        knowledge: { score, level },
        starred: false,
    };
}

describe('pickFocused', () => {
    const weak = Array.from({ length: 10 }, (_, index) =>
        card(`weak${index}`, 0.2, 'learning'),
    );
    const known = Array.from({ length: 10 }, (_, index) =>
        card(`known${index}`, 0.9, 'known'),
    );

    it('weights weak terms about three times as heavily as known ones', () => {
        expect(focusWeight(weak[0]) / focusWeight(known[0])).toBeCloseTo(
            3.6,
            1,
        );
    });

    it('picks the requested number of different cards', () => {
        const picked = pickFocused([...weak, ...known], 8);

        expect(picked).toHaveLength(8);
        expect(new Set(picked.map((entry) => entry.id)).size).toBe(8);
    });

    it('favors weak terms but still includes known ones over many tests', () => {
        let weakPicks = 0;
        let knownPicks = 0;

        for (let run = 0; run < 400; run++) {
            for (const entry of pickFocused([...weak, ...known], 5)) {
                if (entry.knowledge.level === 'known') {
                    knownPicks++;
                } else {
                    weakPicks++;
                }
            }
        }

        expect(weakPicks).toBeGreaterThan(knownPicks * 2);
        expect(knownPicks).toBeGreaterThan(0);
    });
});
