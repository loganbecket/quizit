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
