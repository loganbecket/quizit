import { describe, expect, it } from 'vitest';
import {
    blitzMultiplier,
    blitzPrompt,
    buildChoices,
    crossMilliseconds,
    fallMilliseconds,
    formatScore,
    nextCard,
    playableCards,
    quickPoints,
} from '@/lib/games';
import type { DeckCard } from '@/types';

function card(
    id: string,
    term = `term ${id}`,
    definition = `def ${id}`,
): DeckCard {
    return {
        id,
        term,
        definition,
        knowledge: { score: 0.5, level: 'new' },
        starred: false,
    };
}

const deck = Array.from({ length: 8 }, (_, index) => card(`c${index}`));

describe('playableCards', () => {
    it('keeps the chosen cards, or the whole deck when none are chosen', () => {
        expect(playableCards(deck)).toHaveLength(8);
        expect(
            playableCards(deck, ['c1', 'c4']).map((other) => other.id),
        ).toEqual(['c1', 'c4']);
    });

    it('drops a card that repeats a term or a definition', () => {
        const cards = [
            card('a', 'Dog', 'canis'),
            card('b', 'dog ', 'hound'),
            card('c', 'Cat', 'Canis'),
            card('d', 'Bird', 'avis'),
        ];

        expect(playableCards(cards).map((other) => other.id)).toEqual([
            'a',
            'd',
        ]);
    });
});

describe('nextCard', () => {
    it('never picks a card to avoid while there are others', () => {
        for (let round = 0; round < 50; round++) {
            expect(nextCard(deck.slice(0, 2), ['c0']).id).toBe('c1');
        }
    });

    it('still picks a card when every card is to be avoided', () => {
        expect(nextCard(deck.slice(0, 1), ['c0']).id).toBe('c0');
    });
});

describe('buildChoices', () => {
    it('includes the right answer once among different ones', () => {
        const choices = buildChoices(deck[2], deck, 'definition');

        expect(choices).toHaveLength(4);
        expect(choices.filter((choice) => choice === 'def c2')).toHaveLength(1);
        expect(new Set(choices).size).toBe(4);
    });

    it('offers fewer choices for a small deck', () => {
        expect(buildChoices(deck[0], deck.slice(0, 2), 'term')).toHaveLength(2);
    });
});

describe('blitzPrompt', () => {
    it("shows the term's own definition for a match", () => {
        const prompt = blitzPrompt(deck[3], deck, () => 0.1);

        expect(prompt).toMatchObject({ isMatch: true, definition: 'def c3' });
    });

    it('shows another definition otherwise', () => {
        const prompt = blitzPrompt(deck[3], deck, () => 0.9);

        expect(prompt.isMatch).toBe(false);
        expect(prompt.definition).not.toBe('def c3');
    });
});

describe('scoring and speed', () => {
    it('gives more points for an early answer', () => {
        expect(quickPoints(0)).toBe(200);
        expect(quickPoints(0.5)).toBe(150);
        expect(quickPoints(1)).toBe(100);
        expect(quickPoints(2)).toBe(100);
    });

    it('speeds up but has a floor', () => {
        expect(fallMilliseconds(0)).toBe(9000);
        expect(fallMilliseconds(10)).toBeLessThan(9000);
        expect(fallMilliseconds(500)).toBe(3000);
        expect(crossMilliseconds(0)).toBe(8000);
        expect(crossMilliseconds(500)).toBe(3500);
    });

    it('raises the blitz multiplier every five in a row, up to four', () => {
        expect(blitzMultiplier(0)).toBe(1);
        expect(blitzMultiplier(4)).toBe(1);
        expect(blitzMultiplier(5)).toBe(2);
        expect(blitzMultiplier(10)).toBe(3);
        expect(blitzMultiplier(40)).toBe(4);
    });

    it('formats a score with commas', () => {
        expect(formatScore(12345)).toBe('12,345');
    });
});
