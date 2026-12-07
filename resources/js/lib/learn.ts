import { shuffle } from '@/lib/study';
import { buildQuestions } from '@/lib/testQuestions';
import type { AnswerMode, AnswerSide, Question } from '@/lib/testQuestions';
import type { DeckCard } from '@/types';

/**
 * How many terms learn mode works on at once.
 */
export const roundSize = 7;

/**
 * Where a term is in a learn session: first it must be picked from choices, then typed.
 * A typed right answer finishes it for the session.
 */
export type LearnStage = 'choose' | 'type' | 'done';

export type LearnTerm = {
    card: DeckCard;
    stage: LearnStage;
    misses: number;
};

/**
 * Order the terms to learn: the least known first, with a little shuffling among terms
 * that are known about as well. Known terms are left out unless the student asks for
 * them, or every term is known.
 */
export function learnOrder(
    cards: readonly DeckCard[],
    includeKnown: boolean,
    random: () => number = Math.random,
): DeckCard[] {
    const unknown = cards.filter((card) => card.knowledge.level !== 'known');
    const pool = includeKnown || unknown.length === 0 ? [...cards] : unknown;

    return pool
        .map((card) => ({ card, key: card.knowledge.score + random() * 0.15 }))
        .sort((a, b) => a.key - b.key)
        .map(({ card }) => card);
}

/**
 * Start a term. A term that the student mostly gets right goes straight to typing.
 */
export function startTerm(card: DeckCard): LearnTerm {
    const familiar =
        card.knowledge.level === 'familiar' || card.knowledge.level === 'known';

    return { card, stage: familiar ? 'type' : 'choose', misses: 0 };
}

/**
 * Move a term on after an answer. A right answer moves it one stage on; a miss keeps it
 * where it is, so it comes back next round.
 */
export function afterAnswer(term: LearnTerm, correct: boolean): LearnTerm {
    if (!correct) {
        return { ...term, misses: term.misses + 1 };
    }

    return { ...term, stage: term.stage === 'choose' ? 'type' : 'done' };
}

/**
 * Make the question for a term at its stage. "Both" picks a side at random each time.
 */
export function learnQuestion(
    term: LearnTerm,
    allCards: readonly DeckCard[],
    mode: AnswerMode,
    random: () => number = Math.random,
): Question {
    const side: AnswerSide =
        mode === 'both' ? (random() < 0.5 ? 'term' : 'definition') : mode;
    const kind = term.stage === 'choose' ? 'multiple_choice' : 'written';

    const [question] = buildQuestions([term.card], allCards, {
        answerMode: side,
        mix: {
            true_false: 0,
            matching: 0,
            multiple_choice: kind === 'multiple_choice' ? 1 : 0,
            written: kind === 'written' ? 1 : 0,
        },
    });

    return question;
}

/**
 * Fill the active terms up to a round's size from the waiting ones, and shuffle the
 * order for the next round.
 */
export function nextRound(
    active: readonly LearnTerm[],
    waiting: DeckCard[],
): { active: LearnTerm[]; waiting: DeckCard[] } {
    const stillActive = active.filter((term) => term.stage !== 'done');
    const added = waiting
        .slice(0, Math.max(0, roundSize - stillActive.length))
        .map(startTerm);

    return {
        active: shuffle([...stillActive, ...added]),
        waiting: waiting.slice(added.length),
    };
}
