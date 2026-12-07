import { pickFocused, shuffle } from '@/lib/study';
import type { DeckCard } from '@/types';

/**
 * One tile on the match board: a term or a definition. Two tiles match when they share
 * a card.
 */
export type MatchTile = {
    key: string;
    cardId: string;
    side: 'term' | 'definition';
    text: string;
};

/**
 * Lay out a board of `pairCount` pairs, favoring the terms that the student knows least.
 * Two cards with the same text on one side can't both be on the board, or a right
 * pair could look wrong.
 */
export function buildBoard(
    cards: readonly DeckCard[],
    pairCount: number,
): MatchTile[] {
    const picked: DeckCard[] = [];
    const terms = new Set<string>();
    const definitions = new Set<string>();

    for (const card of pickFocused(cards, cards.length)) {
        if (picked.length === pairCount) {
            break;
        }

        if (terms.has(card.term) || definitions.has(card.definition)) {
            continue;
        }

        terms.add(card.term);
        definitions.add(card.definition);
        picked.push(card);
    }

    return shuffle(
        picked.flatMap((card): MatchTile[] => [
            {
                key: `${card.id}-term`,
                cardId: card.id,
                side: 'term',
                text: card.term,
            },
            {
                key: `${card.id}-definition`,
                cardId: card.id,
                side: 'definition',
                text: card.definition,
            },
        ]),
    );
}

export function isPair(a: MatchTile, b: MatchTile): boolean {
    return a.cardId === b.cardId && a.side !== b.side;
}

/**
 * Show a time such as 12345 milliseconds as "12.3".
 */
export function formatSeconds(milliseconds: number): string {
    return (Math.floor(milliseconds / 100) / 10).toFixed(1);
}
