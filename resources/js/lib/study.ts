import type { TestAttempt } from '@/types';

export type CardSeparator = 'tab' | 'comma' | 'dash';
export type LineSeparator = 'newline' | 'semicolon';

const termSeparators: Record<CardSeparator, RegExp> = {
    tab: /\t/,
    comma: /,/,
    dash: /\s+[-–—]\s+/,
};

const lineSplitters: Record<LineSeparator, RegExp> = {
    newline: /\r?\n/,
    semicolon: /;/,
};

/**
 * Guess how pasted text separates cards, and terms from definitions.
 * Several lines mean one card per line; a single line with semicolons means one
 * card per semicolon. The term separator is the one that splits the most cards
 * into a term and a definition. A tie goes to tab, then dash, then comma, because
 * commas often appear inside definitions.
 */
export function detectSeparators(text: string): {
    cardSeparator: CardSeparator;
    lineSeparator: LineSeparator;
} {
    const nonEmptyLines = text
        .split(lineSplitters.newline)
        .filter((line) => line.trim() !== '');
    const lineSeparator: LineSeparator =
        nonEmptyLines.length <= 1 && text.includes(';')
            ? 'semicolon'
            : 'newline';
    const cards = text
        .split(lineSplitters[lineSeparator])
        .filter((card) => card.trim() !== '');

    let best: CardSeparator = 'tab';
    let bestCount = 0;

    for (const separator of ['tab', 'dash', 'comma'] as const) {
        const count = cards.filter((card) => {
            const match = termSeparators[separator].exec(card);

            return (
                match !== null &&
                card.slice(0, match.index).trim() !== '' &&
                card.slice(match.index + match[0].length).trim() !== ''
            );
        }).length;

        if (count > bestCount) {
            best = separator;
            bestCount = count;
        }
    }

    return { cardSeparator: best, lineSeparator };
}

/**
 * Turn pasted text into term and definition pairs.
 */
export function parseCards(
    text: string,
    cardSeparator: CardSeparator,
    lineSeparator: LineSeparator,
): { term: string; definition: string }[] {
    const lines = text.split(lineSplitters[lineSeparator]);

    return lines
        .map((line) => {
            const match = termSeparators[cardSeparator].exec(line);

            if (!match) {
                return { term: line.trim(), definition: '' };
            }

            return {
                term: line.slice(0, match.index).trim(),
                definition: line.slice(match.index + match[0].length).trim(),
            };
        })
        .filter((card) => card.term !== '' || card.definition !== '');
}

/**
 * Return a shuffled copy of a list.
 */
export function shuffle<T>(items: readonly T[]): T[] {
    const copy = [...items];

    for (let index = copy.length - 1; index > 0; index--) {
        const swapIndex = Math.floor(Math.random() * (index + 1));
        [copy[index], copy[swapIndex]] = [copy[swapIndex], copy[index]];
    }

    return copy;
}

/**
 * Format a test attempt as a percentage.
 */
export function scorePercent(attempt: TestAttempt): number {
    return Math.round((attempt.correct_count / attempt.question_count) * 100);
}

/**
 * Format a test attempt date for display.
 */
export function formatTakenAt(attempt: TestAttempt): string {
    if (!attempt.taken_at) {
        return '';
    }

    return new Date(attempt.taken_at).toLocaleString(undefined, {
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    });
}
