export type StudySet = {
    id: number;
    title: string;
    description: string | null;
};

export type StudyCard = {
    id: number;
    term: string;
    definition: string;
};

export type TestAttempt = {
    id: number;
    correct_count: number;
    question_count: number;
    taken_at: string | null;
};

export type StudySetSummary = StudySet & {
    cards_count: number;
    last_score: TestAttempt | null;
};

export type CardDraft = {
    key: number;
    term: string;
    definition: string;
};

export type QuestionKindName =
    | 'true_false'
    | 'multiple_choice'
    | 'matching'
    | 'written';

export type ResultAttempt = TestAttempt & {
    kinds: QuestionKindName[];
};

export type ResultStats = {
    tests_taken: number;
    latest: number | null;
    best: number | null;
    average: number | null;
};

export type KindAccuracy = {
    kind: QuestionKindName;
    correct: number;
    total: number;
};

export type CardToReview = {
    term: string;
    definition: string;
    asked: number;
    missed: number;
    last_correct: boolean;
};
