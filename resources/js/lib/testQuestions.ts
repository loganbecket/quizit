import { shuffle } from '@/lib/study';
import type { DeckCard } from '@/types';

export type AnswerSide = 'term' | 'definition';

/**
 * What a test asks for: always the term, always the definition, or both in about equal parts.
 */
export type AnswerMode = AnswerSide | 'both';

export type QuestionKind =
    | 'true_false'
    | 'multiple_choice'
    | 'matching'
    | 'written';

/**
 * The question kinds in the order that a test shows them.
 */
export const questionKinds: { kind: QuestionKind; label: string }[] = [
    { kind: 'true_false', label: 'True/false' },
    { kind: 'multiple_choice', label: 'Multiple choice' },
    { kind: 'matching', label: 'Matching' },
    { kind: 'written', label: 'Written' },
];

/**
 * The most cards that one matching group holds.
 */
export const matchingGroupSize = 5;

type BaseQuestion = {
    key: string;
    card: DeckCard;
    // The side that the student answers with. The prompt shows the other side.
    side: AnswerSide;
    prompt: string;
    correctAnswer: string;
};

export type TrueFalseQuestion = BaseQuestion & {
    kind: 'true_false';
    shownAnswer: string;
};

export type MultipleChoiceQuestion = BaseQuestion & {
    kind: 'multiple_choice';
    options: string[];
};

export type MatchingQuestion = BaseQuestion & {
    kind: 'matching';
    groupKey: string;
    options: string[];
};

export type WrittenQuestion = BaseQuestion & {
    kind: 'written';
};

export type Question =
    | TrueFalseQuestion
    | MultipleChoiceQuestion
    | MatchingQuestion
    | WrittenQuestion;

/**
 * Questions shown together: one matching group, or one question of another kind.
 */
export type QuestionBlock =
    | { kind: 'matching'; key: string; questions: MatchingQuestion[] }
    | {
          kind: Exclude<QuestionKind, 'matching'>;
          key: string;
          questions: [Exclude<Question, MatchingQuestion>];
      };

/**
 * How much of a test each question kind gets, from 0 (none) to 100.
 * The numbers are relative: 50 and 50 mean the same mix as 100 and 100.
 */
export type QuestionMix = Record<QuestionKind, number>;

export const evenMix: QuestionMix = {
    true_false: 25,
    multiple_choice: 25,
    matching: 25,
    written: 25,
};

export type TestOptions = {
    answerMode: AnswerMode;
    mix: QuestionMix;
};

/**
 * Pick a side for each of `count` questions. In "both" mode, half of them ask for the
 * term and half for the definition, in random order.
 */
function pickSides(count: number, mode: AnswerMode): AnswerSide[] {
    if (mode !== 'both') {
        return Array<AnswerSide>(count).fill(mode);
    }

    const first: AnswerSide = Math.random() < 0.5 ? 'term' : 'definition';
    const second: AnswerSide = first === 'term' ? 'definition' : 'term';

    return shuffle(
        Array.from({ length: count }, (_, index) =>
            index % 2 === 0 ? first : second,
        ),
    );
}

function answerFor(card: DeckCard, side: AnswerSide): string {
    return side === 'term' ? card.term : card.definition;
}

function promptFor(card: DeckCard, side: AnswerSide): string {
    return side === 'term' ? card.definition : card.term;
}

/**
 * Pick up to `count` different answers from the set that are not `exclude`.
 */
function otherAnswers(
    allCards: readonly DeckCard[],
    side: AnswerSide,
    exclude: readonly string[],
    count: number,
): string[] {
    const answers = new Set(
        allCards
            .map((card) => answerFor(card, side))
            .filter((answer) => !exclude.includes(answer)),
    );

    return shuffle([...answers]).slice(0, count);
}

/**
 * Turn a mix into a number of questions for each kind, in display order.
 * Each kind gets its share of the questions, and the leftover questions go to
 * the kinds with the largest remainders. Matching never gets a group of one
 * card when another kind can take it.
 */
export function mixCounts(
    cardCount: number,
    mix: QuestionMix,
): Record<QuestionKind, number> {
    const kinds = questionKinds.map(({ kind }) => kind);
    const counts = Object.fromEntries(kinds.map((kind) => [kind, 0])) as Record<
        QuestionKind,
        number
    >;
    const weights = kinds.map((kind) => Math.max(0, mix[kind] ?? 0));
    const totalWeight = weights.reduce((sum, weight) => sum + weight, 0);

    if (totalWeight === 0 || cardCount === 0) {
        return counts;
    }

    const exact = weights.map((weight) => (weight / totalWeight) * cardCount);
    kinds.forEach((kind, index) => {
        counts[kind] = Math.floor(exact[index]);
    });

    let leftover =
        cardCount - kinds.reduce((sum, kind) => sum + counts[kind], 0);
    const byRemainder = kinds
        .map((kind, index) => ({
            kind,
            remainder: exact[index] - Math.floor(exact[index]),
            weight: weights[index],
        }))
        .filter(({ weight }) => weight > 0)
        .sort((a, b) => b.remainder - a.remainder);

    for (let index = 0; leftover > 0; index++, leftover--) {
        counts[byRemainder[index % byRemainder.length].kind]++;
    }

    const others = kinds.filter(
        (kind) => kind !== 'matching' && weights[kinds.indexOf(kind)] > 0,
    );

    if (counts.matching === 1 && others.length > 0) {
        const donor = [...others].sort((a, b) => counts[b] - counts[a])[0];

        if (counts[donor] >= 2) {
            counts[donor]--;
            counts.matching = 2;
        } else {
            counts[donor]++;
            counts.matching = 0;
        }
    }

    return counts;
}

/**
 * List the kind of each question in display order.
 */
export function assignKinds(
    cardCount: number,
    mix: QuestionMix,
): QuestionKind[] {
    const counts = mixCounts(cardCount, mix);

    return questionKinds.flatMap(({ kind }) =>
        Array<QuestionKind>(counts[kind]).fill(kind),
    );
}

/**
 * Build a test from cards. `allCards` supplies the wrong answers.
 */
export function buildQuestions(
    cards: readonly DeckCard[],
    allCards: readonly DeckCard[],
    options: TestOptions,
): Question[] {
    const shuffled = shuffle(cards);
    const kinds = assignKinds(shuffled.length, options.mix);
    const sides = pickSides(shuffled.length, options.answerMode);
    const questions: Question[] = [];
    const matchingCards: DeckCard[] = [];

    shuffled.forEach((card, index) => {
        const kind = kinds[index];
        const side = sides[index];
        const base = {
            key: `${kind}-${card.id}-${index}`,
            card,
            side,
            prompt: promptFor(card, side),
            correctAnswer: answerFor(card, side),
        };

        if (kind === 'true_false') {
            const [wrongAnswer] = otherAnswers(
                allCards,
                side,
                [base.correctAnswer],
                1,
            );
            const showCorrect =
                wrongAnswer === undefined || Math.random() < 0.5;

            questions.push({
                ...base,
                kind,
                shownAnswer: showCorrect ? base.correctAnswer : wrongAnswer,
            });
        } else if (kind === 'multiple_choice') {
            questions.push({
                ...base,
                kind,
                options: shuffle([
                    base.correctAnswer,
                    ...otherAnswers(allCards, side, [base.correctAnswer], 3),
                ]),
            });
        } else if (kind === 'matching') {
            matchingCards.push(card);
        } else {
            questions.push({ ...base, kind: 'written' });
        }
    });

    const groupCount = Math.ceil(matchingCards.length / matchingGroupSize);
    // A matching group shares one list of answers, so the whole group asks for one side.
    const groupSides = pickSides(groupCount, options.answerMode);

    for (let group = 0; group < groupCount; group++) {
        const side = groupSides[group];
        const groupCards = matchingCards.filter(
            (_, index) => index % groupCount === group,
        );
        const answers = [
            ...new Set(groupCards.map((card) => answerFor(card, side))),
        ];
        const extras = otherAnswers(
            allCards,
            side,
            answers,
            Math.max(0, 3 - answers.length),
        );
        const groupOptions = shuffle([...answers, ...extras]);
        const groupKey = `matching-${group}`;
        const insertAt = questions.findIndex(
            (question) => question.kind === 'written',
        );

        const groupQuestions: MatchingQuestion[] = groupCards.map((card) => ({
            key: `${groupKey}-${card.id}`,
            card,
            side,
            prompt: promptFor(card, side),
            correctAnswer: answerFor(card, side),
            kind: 'matching',
            groupKey,
            options: groupOptions,
        }));

        questions.splice(
            insertAt === -1 ? questions.length : insertAt,
            0,
            ...groupQuestions,
        );
    }

    return questions;
}

/**
 * Group questions for display: each matching group becomes one block.
 */
export function groupQuestions(
    questions: readonly Question[],
): QuestionBlock[] {
    const blocks: QuestionBlock[] = [];

    for (const question of questions) {
        if (question.kind === 'matching') {
            const last = blocks.at(-1);

            if (last?.kind === 'matching' && last.key === question.groupKey) {
                last.questions.push(question);
            } else {
                blocks.push({
                    kind: 'matching',
                    key: question.groupKey,
                    questions: [question],
                });
            }
        } else {
            blocks.push({
                kind: question.kind,
                key: question.key,
                questions: [question],
            });
        }
    }

    return blocks;
}

/**
 * Make a written answer comparable: ignore case, accents, punctuation, and extra spaces.
 */
export function normalizeAnswer(answer: string): string {
    return answer
        .normalize('NFD')
        .replace(/\p{M}/gu, '')
        .toLowerCase()
        .replace(/[^\p{L}\p{N}\s]/gu, ' ')
        .replace(/\s+/g, ' ')
        .trim();
}

/**
 * Decide whether an answer to a question is correct.
 */
export function isCorrect(
    question: Question,
    answer: string | undefined,
): boolean {
    if (answer === undefined) {
        return false;
    }

    switch (question.kind) {
        case 'true_false':
            return (
                answer ===
                String(question.shownAnswer === question.correctAnswer)
            );
        case 'written':
            return (
                normalizeAnswer(answer) !== '' &&
                normalizeAnswer(answer) ===
                    normalizeAnswer(question.correctAnswer)
            );
        default:
            return answer === question.correctAnswer;
    }
}
