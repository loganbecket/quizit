import { pickFocused, shuffle } from '@/lib/study';
import type { DeckCard } from '@/types';

/** What a game page gets from the server, beside the deck and its cards. */
export type ArcadeGameInfo = {
    key: string;
    title: string;
    href: string;
    scoresUrl: string;
};

/** Each arcade game with lives starts with this many. */
export const STARTING_LIVES = 3;

/** How long the blitz lasts, in milliseconds. */
export const BLITZ_MILLISECONDS = 60_000;

function normalized(text: string): string {
    return text.trim().toLowerCase();
}

/**
 * Get the cards that a game asks about: the chosen ones, such as the newest words, or the
 * whole deck. A card whose term or definition repeats an earlier card's is left out, so
 * every question has only one right answer.
 */
export function playableCards(
    cards: readonly DeckCard[],
    focus: readonly string[] = [],
): DeckCard[] {
    const pool = focus.length
        ? cards.filter((card) => focus.includes(card.id))
        : cards;
    const terms = new Set<string>();
    const definitions = new Set<string>();

    return pool.filter((card) => {
        const term = normalized(card.term);
        const definition = normalized(card.definition);

        if (terms.has(term) || definitions.has(definition)) {
            return false;
        }

        terms.add(term);
        definitions.add(definition);

        return true;
    });
}

/**
 * Pick the next card to ask about, favoring the terms that the student knows least.
 * A card never comes twice in a row, and cards in `avoid`, such as the ones already on
 * screen, are skipped while there are others.
 */
export function nextCard(
    pool: readonly DeckCard[],
    avoid: readonly string[] = [],
    random: () => number = Math.random,
): DeckCard {
    const fresh = pool.filter((card) => !avoid.includes(card.id));

    return pickFocused(fresh.length ? fresh : pool, 1, random)[0];
}

/**
 * Choose up to `count` answers for a card: its own term or definition, and others from
 * the deck that read differently, in random order.
 */
export function buildChoices(
    card: DeckCard,
    deck: readonly DeckCard[],
    side: 'term' | 'definition',
    count = 4,
): string[] {
    const right = card[side];
    const seen = new Set([normalized(right)]);
    const wrong: string[] = [];

    for (const other of shuffle(deck)) {
        if (wrong.length === count - 1) {
            break;
        }

        const text = other[side];

        if (!seen.has(normalized(text))) {
            seen.add(normalized(text));
            wrong.push(text);
        }
    }

    return shuffle([right, ...wrong]);
}

/**
 * Pick a term from the deck that is not the right one, for a decoy asteroid.
 */
export function decoyTerm(
    target: DeckCard,
    deck: readonly DeckCard[],
    random: () => number = Math.random,
): string | null {
    const others = deck.filter(
        (card) => normalized(card.term) !== normalized(target.term),
    );

    return others.length
        ? others[Math.floor(random() * others.length)].term
        : null;
}

export function isSameText(a: string, b: string): boolean {
    return normalized(a) === normalized(b);
}

/**
 * How long a term takes to fall to the ground: nine seconds at first, a little faster
 * after each right answer, and never under three seconds.
 */
export function fallMilliseconds(cleared: number): number {
    return Math.max(3000, Math.round(9000 * 0.94 ** cleared));
}

/**
 * How long an asteroid takes to cross the screen: eight seconds at first, a little faster
 * after each right answer, and never under 3.5 seconds.
 */
export function crossMilliseconds(cleared: number): number {
    return Math.max(3500, Math.round(8000 * 0.95 ** cleared));
}

/**
 * Points for a right answer: 100, plus up to 100 more for answering early. `used` is how
 * much of the time was gone, from 0 to 1.
 */
export function quickPoints(used: number): number {
    return 100 + Math.round(100 * (1 - Math.min(1, Math.max(0, used))));
}

/** A blitz question: a term with its own definition or with another term's. */
export type BlitzPrompt = {
    card: DeckCard;
    definition: string;
    isMatch: boolean;
};

/**
 * Make a blitz question. About half of them show the term's own definition.
 */
export function blitzPrompt(
    card: DeckCard,
    deck: readonly DeckCard[],
    random: () => number = Math.random,
): BlitzPrompt {
    const others = deck.filter(
        (other) => !isSameText(other.definition, card.definition),
    );

    if (others.length === 0 || random() < 0.5) {
        return { card, definition: card.definition, isMatch: true };
    }

    return {
        card,
        definition: others[Math.floor(random() * others.length)].definition,
        isMatch: false,
    };
}

/**
 * The blitz multiplier for a run of right answers: double after five in a row, triple
 * after ten, and at most four times.
 */
export function blitzMultiplier(streak: number): number {
    return Math.min(4, 1 + Math.floor(streak / 5));
}

/**
 * Show a score such as 12345 as "12,345".
 */
export function formatScore(score: number): string {
    return score.toLocaleString('en-US');
}
