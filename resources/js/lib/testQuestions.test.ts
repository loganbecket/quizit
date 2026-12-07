import { describe, expect, it } from 'vitest';
import {
    assignKinds,
    buildQuestions,
    groupQuestions,
    isCorrect,
    mixCounts,
    normalizeAnswer,
} from '@/lib/testQuestions';
import type { Question, QuestionKind, QuestionMix } from '@/lib/testQuestions';
import type { DeckCard } from '@/types';

function only(...kinds: QuestionKind[]): QuestionMix {
    return {
        true_false: kinds.includes('true_false') ? 50 : 0,
        multiple_choice: kinds.includes('multiple_choice') ? 50 : 0,
        matching: kinds.includes('matching') ? 50 : 0,
        written: kinds.includes('written') ? 50 : 0,
    };
}

const cards: DeckCard[] = Array.from({ length: 12 }, (_, index) => ({
    id: `c${index + 1}`,
    term: `term ${index + 1}`,
    definition: `definition ${index + 1}`,
    knowledge: { score: 0.5, level: 'new' as const },
    starred: false,
}));

describe('assignKinds', () => {
    it('splits cards evenly in display order', () => {
        expect(
            assignKinds(6, only('written', 'true_false', 'multiple_choice')),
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
        expect(assignKinds(3, only('multiple_choice', 'matching'))).toEqual([
            'multiple_choice',
            'matching',
            'matching',
        ]);
        expect(assignKinds(2, only('multiple_choice', 'matching'))).toEqual([
            'multiple_choice',
            'multiple_choice',
        ]);
        expect(assignKinds(1, only('multiple_choice', 'matching'))).toEqual([
            'multiple_choice',
        ]);
    });

    it('allows a single matching card when matching is the only kind', () => {
        expect(assignKinds(1, only('matching'))).toEqual(['matching']);
    });
});

describe('mixCounts', () => {
    it('splits questions by the slider weights', () => {
        expect(
            mixCounts(20, {
                true_false: 0,
                multiple_choice: 60,
                matching: 0,
                written: 40,
            }),
        ).toEqual({
            true_false: 0,
            multiple_choice: 12,
            matching: 0,
            written: 8,
        });
    });

    it('treats weights as relative and always adds up to the question count', () => {
        const counts = mixCounts(10, {
            true_false: 10,
            multiple_choice: 10,
            matching: 0,
            written: 80,
        });

        expect(Object.values(counts).reduce((a, b) => a + b, 0)).toBe(10);
        expect(counts).toEqual(
            mixCounts(10, {
                true_false: 1,
                multiple_choice: 1,
                matching: 0,
                written: 8,
            }),
        );
        expect(counts.written).toBe(8);
    });

    it('turns a one-card matching group into two by taking from the biggest kind', () => {
        expect(
            mixCounts(10, {
                true_false: 10,
                multiple_choice: 10,
                matching: 10,
                written: 70,
            }),
        ).toEqual({
            true_false: 1,
            multiple_choice: 1,
            matching: 2,
            written: 6,
        });
    });

    it('gives a kind with a small weight no questions only when the rounding says so', () => {
        expect(
            mixCounts(10, {
                true_false: 5,
                multiple_choice: 95,
                matching: 0,
                written: 0,
            }),
        ).toEqual({
            true_false: 1,
            multiple_choice: 9,
            matching: 0,
            written: 0,
        });
    });

    it('gives nothing when every slider is at zero', () => {
        expect(
            mixCounts(10, {
                true_false: 0,
                multiple_choice: 0,
                matching: 0,
                written: 0,
            }),
        ).toEqual({
            true_false: 0,
            multiple_choice: 0,
            matching: 0,
            written: 0,
        });
    });
});

describe('buildQuestions', () => {
    it('makes one question per card with the chosen kinds', () => {
        const questions = buildQuestions(cards, cards, {
            answerMode: 'term',
            mix: only('true_false', 'multiple_choice', 'matching', 'written'),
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
            answerMode: 'definition',
            mix: only('written'),
        });

        expect(question.prompt).toBe('term 1');
        expect(question.correctAnswer).toBe('definition 1');
    });

    it('splits "both" about evenly between terms and definitions', () => {
        const questions = buildQuestions(cards, cards, {
            answerMode: 'both',
            mix: only('true_false', 'multiple_choice', 'written'),
        });
        const terms = questions.filter((question) => question.side === 'term');

        expect(terms).toHaveLength(cards.length / 2);

        for (const question of questions) {
            const [term, definition] = [
                question.card.term,
                question.card.definition,
            ];

            expect([question.prompt, question.correctAnswer]).toEqual(
                question.side === 'term'
                    ? [definition, term]
                    : [term, definition],
            );

            if (question.kind === 'multiple_choice') {
                const pool = cards.map((card) =>
                    question.side === 'term' ? card.term : card.definition,
                );

                expect(
                    question.options.every((option) => pool.includes(option)),
                ).toBe(true);
            }
        }
    });

    it('asks for one side across a whole matching group in "both" mode', () => {
        const questions = buildQuestions(cards, cards, {
            answerMode: 'both',
            mix: only('matching'),
        });

        for (const block of groupQuestions(questions)) {
            expect(
                new Set(block.questions.map((question) => question.side)).size,
            ).toBe(1);
        }
    });

    it('gives multiple choice four different options including the answer', () => {
        for (const question of buildQuestions(cards, cards, {
            answerMode: 'term',
            mix: only('multiple_choice'),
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
            answerMode: 'term',
            mix: only('matching'),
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
            answerMode: 'term',
            mix: only('matching'),
        });

        expect(question.kind === 'matching' && question.options).toHaveLength(
            3,
        );
    });

    it('shows a true/false answer from the set', () => {
        const answers = cards.map((card) => card.term);

        for (const question of buildQuestions(cards, cards, {
            answerMode: 'term',
            mix: only('true_false'),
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
        side: 'term' as const,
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
