import { describe, expect, it } from 'vitest';
import { buildBoard, formatSeconds, isPair } from '@/lib/match';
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

describe('buildBoard', () => {
    it('lays out a term and a definition tile for each pair', () => {
        const board = buildBoard(
            Array.from({ length: 10 }, (_, index) => card(`c${index}`)),
            6,
        );

        expect(board).toHaveLength(12);
        expect(new Set(board.map((tile) => tile.cardId)).size).toBe(6);
        expect(board.filter((tile) => tile.side === 'term')).toHaveLength(6);
    });

    it('never puts two cards with the same text on the board', () => {
        const board = buildBoard(
            [
                card('a', 'Dux', 'leader'),
                card('b', 'Dux', 'general'),
                card('c'),
            ],
            3,
        );

        expect(board).toHaveLength(4);
        expect(board.filter((tile) => tile.text === 'Dux')).toHaveLength(1);
    });
});

describe('isPair', () => {
    it('matches a term with its own definition only', () => {
        const [a, b] = [card('a'), card('b')];
        const tile = (entry: DeckCard, side: 'term' | 'definition') => ({
            key: `${entry.id}-${side}`,
            cardId: entry.id,
            side,
            text: entry[side],
        });

        expect(isPair(tile(a, 'term'), tile(a, 'definition'))).toBe(true);
        expect(isPair(tile(a, 'term'), tile(b, 'definition'))).toBe(false);
        expect(isPair(tile(a, 'term'), tile(a, 'term'))).toBe(false);
    });
});

describe('formatSeconds', () => {
    it('shows tenths of a second, rounded down', () => {
        expect(formatSeconds(12345)).toBe('12.3');
        expect(formatSeconds(999)).toBe('0.9');
    });
});
