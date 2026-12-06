import { describe, expect, it } from 'vitest';
import {
    assignKinds,
    buildQuestions,
    groupQuestions,
    isCorrect,
    normalizeAnswer,
} from '@/lib/testQuestions';
import type { Question } from '@/lib/testQuestions';
import type { StudyCard } from '@/types';

const cards: StudyCard[] = Array.from({ length: 12 }, (_, index) => ({
    id: index + 1,
    term: `term ${index + 1}`,
    definition: `definition ${index + 1}`,
}));

describe('assignKinds', () => {
    it('splits cards evenly in display order', () => {
        expect(
            assignKinds(6, ['written', 'true_false', 'multiple_choice']),
        ).toEqual([
            'true_false',
            'true_false',
            'multiple_choice',
            'multiple_choice',
            'written',
            'written',
        ]);
    });

    it('never makes a matching group of one card when another kind is on', () => {
        expect(assignKinds(3, ['multiple_choice', 'matching'])).toEqual([
            'multiple_choice',
            'matching',
            'matching',
        ]);
        expect(assignKinds(2, ['multiple_choice', 'matching'])).toEqual([
            'multiple_choice',
            'multiple_choice',
        ]);
        expect(assignKinds(1, ['multiple_choice', 'matching'])).toEqual([
            'multiple_choice',
        ]);
    });

    it('allows a single matching card when matching is the only kind', () => {
        expect(assignKinds(1, ['matching'])).toEqual(['matching']);
    });
});

describe('buildQuestions', () => {
    it('makes one question per card with the chosen kinds', () => {
        const questions = buildQuestions(cards, cards, {
            answerSide: 'term',
            kinds: ['true_false', 'multiple_choice', 'matching', 'written'],
        });

        expect(questions).toHaveLength(cards.length);
        expect(
            new Set(questions.map((question) => question.card.id)).size,
        ).toBe(cards.length);
        expect(questions.map((question) => question.kind)).toEqual([
            ...Array(3).fill('true_false'),
            ...Array(3).fill('multiple_choice'),
            ...Array(3).fill('matching'),
            ...Array(3).fill('written'),
        ]);
    });

    it('answers with the chosen side', () => {
        const [question] = buildQuestions([cards[0]], cards, {
            answerSide: 'definition',
            kinds: ['written'],
        });

        expect(question.prompt).toBe('term 1');
        expect(question.correctAnswer).toBe('definition 1');
    });

    it('gives multiple choice four different options including the answer', () => {
        for (const question of buildQuestions(cards, cards, {
            answerSide: 'term',
            kinds: ['multiple_choice'],
        })) {
            if (question.kind !== 'multiple_choice') {
                throw new Error('expected multiple choice');
            }

            expect(question.options).toHaveLength(4);
            expect(new Set(question.options).size).toBe(4);
            expect(question.options).toContain(question.correctAnswer);
        }
    });

    it('keeps matching groups to five cards that share their options', () => {
        const questions = buildQuestions(cards, cards, {
            answerSide: 'term',
            kinds: ['matching'],
        });
        const blocks = groupQuestions(questions);

        expect(blocks).toHaveLength(3);

        for (const block of blocks) {
            expect(block.kind).toBe('matching');
            expect(block.questions.length).toBeLessThanOrEqual(5);

            for (const question of block.questions) {
                if (question.kind !== 'matching') {
                    throw new Error('expected matching');
                }

                expect(question.options).toContain(question.correctAnswer);
                expect(question.options).toEqual(
                    block.questions[0].kind === 'matching'
                        ? block.questions[0].options
                        : [],
                );
            }
        }
    });

    it('adds wrong options so a small matching group is not a giveaway', () => {
        const [question] = buildQuestions([cards[0]], cards, {
            answerSide: 'term',
            kinds: ['matching'],
        });

        expect(question.kind === 'matching' && question.options).toHaveLength(
            3,
        );
    });

    it('shows a true/false answer from the set', () => {
        const answers = cards.map((card) => card.term);

        for (const question of buildQuestions(cards, cards, {
            answerSide: 'term',
            kinds: ['true_false'],
        })) {
            expect(
                question.kind === 'true_false' &&
                    answers.includes(question.shownAnswer),
            ).toBe(true);
        }
    });
});

describe('isCorrect', () => {
    const base = {
        key: 'k',
        card: cards[0],
        prompt: 'p',
        correctAnswer: 'Domūs',
    };

    it('grades true/false by whether the shown answer is right', () => {
        const shownRight: Question = {
            ...base,
            kind: 'true_false',
            shownAnswer: 'Domūs',
        };
        const shownWrong: Question = {
            ...base,
            kind: 'true_false',
            shownAnswer: 'Via',
        };

        expect(isCorrect(shownRight, 'true')).toBe(true);
        expect(isCorrect(shownRight, 'false')).toBe(false);
        expect(isCorrect(shownWrong, 'false')).toBe(true);
    });

    it('accepts written answers that differ only in case, accents, and punctuation', () => {
        const question: Question = { ...base, kind: 'written' };

        expect(isCorrect(question, '  domus! ')).toBe(true);
        expect(isCorrect(question, 'domu')).toBe(false);
        expect(isCorrect(question, '')).toBe(false);
        expect(isCorrect(question, undefined)).toBe(false);
    });

    it('grades multiple choice and matching by exact option', () => {
        const question: Question = {
            ...base,
            kind: 'multiple_choice',
            options: ['Domūs', 'Via'],
        };

        expect(isCorrect(question, 'Domūs')).toBe(true);
        expect(isCorrect(question, 'Via')).toBe(false);
    });
});

describe('normalizeAnswer', () => {
    it('removes accents, case, punctuation, and extra spaces', () => {
        expect(normalizeAnswer('  Toga   Praetexta. ')).toBe('toga praetexta');
        expect(normalizeAnswer('Mānumissiō')).toBe('manumissio');
    });
});
