import { describe, expect, it } from 'vitest';
import {
    afterAnswer,
    learnOrder,
    learnQuestion,
    nextRound,
    roundSize,
    startTerm,
} from '@/lib/learn';
import type { DeckCard, KnowledgeLevel } from '@/types';

function card(id: string, score: number, level: KnowledgeLevel): DeckCard {
    return {
        id,
        term: `term ${id}`,
        definition: `definition ${id}`,
        knowledge: { score, level },
        starred: false,
    };
}

const deck = [
    card('a', 0.9, 'known'),
    card('b', 0.2, 'learning'),
    card('c', 0.6, 'familiar'),
    card('d', 0.5, 'new'),
];

describe('learnOrder', () => {
    it('puts the least known terms first and leaves known ones out', () => {
        expect(
            learnOrder(deck, false, () => 0).map((entry) => entry.id),
        ).toEqual(['b', 'd', 'c']);
    });

    it('includes known terms when asked, or when every term is known', () => {
        expect(learnOrder(deck, true, () => 0)).toHaveLength(4);
        expect(
            learnOrder(
                [card('x', 0.9, 'known'), card('y', 0.95, 'known')],
                false,
            ),
        ).toHaveLength(2);
    });
});

describe('a term in a session', () => {
    it('starts with choices unless the student mostly knows it', () => {
        expect(startTerm(deck[1]).stage).toBe('choose');
        expect(startTerm(deck[3]).stage).toBe('choose');
        expect(startTerm(deck[2]).stage).toBe('type');
    });

    it('moves from choosing to typing to done, and stays put on a miss', () => {
        let term = startTerm(deck[1]);

        term = afterAnswer(term, false);
        expect(term).toMatchObject({ stage: 'choose', misses: 1 });
        term = afterAnswer(term, true);
        expect(term.stage).toBe('type');
        term = afterAnswer(term, false);
        expect(term).toMatchObject({ stage: 'type', misses: 2 });
        term = afterAnswer(term, true);
        expect(term.stage).toBe('done');
    });

    it('asks multiple choice while choosing and a written question while typing', () => {
        const choose = learnQuestion(startTerm(deck[1]), deck, 'term');
        const type = learnQuestion(startTerm(deck[2]), deck, 'definition');

        expect(choose.kind).toBe('multiple_choice');
        expect(choose.correctAnswer).toBe('term b');
        expect(type.kind).toBe('written');
        expect(type.prompt).toBe('term c');
    });
});

describe('nextRound', () => {
    it('fills the round from the waiting terms and drops finished ones', () => {
        const waiting = Array.from({ length: 10 }, (_, index) =>
            card(`w${index}`, 0.3, 'learning'),
        );
        const first = nextRound([], waiting);

        expect(first.active).toHaveLength(roundSize);
        expect(first.waiting).toHaveLength(3);

        const finished = first.active.map((term, index) =>
            index < 2 ? { ...term, stage: 'done' as const } : term,
        );
        const second = nextRound(finished, first.waiting);

        expect(second.active).toHaveLength(roundSize);
        expect(second.waiting).toHaveLength(1);
        expect(second.active.every((term) => term.stage !== 'done')).toBe(true);
    });
});
