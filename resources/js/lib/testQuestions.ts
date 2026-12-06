import { shuffle } from '@/lib/study';
import type { StudyCard } from '@/types';

export type AnswerSide = 'term' | 'definition';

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
    card: StudyCard;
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

export type TestOptions = {
    answerSide: AnswerSide;
    kinds: QuestionKind[];
};

function answerFor(card: StudyCard, side: AnswerSide): string {
    return side === 'term' ? card.term : card.definition;
}

function promptFor(card: StudyCard, side: AnswerSide): string {
    return side === 'term' ? card.definition : card.term;
}

/**
 * Pick up to `count` different answers from the set that are not `exclude`.
 */
function otherAnswers(
    allCards: readonly StudyCard[],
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
 * Split cards across the chosen question kinds as evenly as possible.
 * Matching never gets a group of one card when another kind can take it.
 */
export function assignKinds(
    cardCount: number,
    kinds: readonly QuestionKind[],
): QuestionKind[] {
    const ordered = questionKinds
        .map(({ kind }) => kind)
        .filter((kind) => kinds.includes(kind));

    if (ordered.length === 0 || cardCount === 0) {
        return [];
    }

    const counts = new Map<QuestionKind, number>();
    ordered.forEach((kind, index) => {
        const share =
            Math.floor(cardCount / ordered.length) +
            (index < cardCount % ordered.length ? 1 : 0);
        counts.set(kind, share);
    });

    if (counts.get('matching') === 1 && ordered.length > 1) {
        const donor = ordered.find(
            (kind) => kind !== 'matching' && counts.get(kind)! >= 2,
        );

        if (donor) {
            counts.set(donor, counts.get(donor)! - 1);
            counts.set('matching', 2);
        } else {
            const receiver = ordered.find((kind) => kind !== 'matching')!;
            counts.set('matching', 0);
            counts.set(receiver, counts.get(receiver)! + 1);
        }
    }

    return ordered.flatMap((kind) =>
        Array<QuestionKind>(counts.get(kind)!).fill(kind),
    );
}

/**
 * Build a test from cards. `allCards` supplies the wrong answers.
 */
export function buildQuestions(
    cards: readonly StudyCard[],
    allCards: readonly StudyCard[],
    options: TestOptions,
): Question[] {
    const side = options.answerSide;
    const shuffled = shuffle(cards);
    const kinds = assignKinds(shuffled.length, options.kinds);
    const questions: Question[] = [];
    const matchingCards: StudyCard[] = [];

    shuffled.forEach((card, index) => {
        const kind = kinds[index];
        const base = {
            key: `${kind}-${card.id}-${index}`,
            card,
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

    for (let group = 0; group < groupCount; group++) {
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
