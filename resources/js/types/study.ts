export type NamedRef = {
    id: number;
    name: string;
};

export type StudySet = {
    id: number;
    title: string;
    description: string | null;
    course: NamedRef | null;
    unit: NamedRef | null;
};

/** How well the student knows a term, from their tests, learn mode, and flashcards. */
export type KnowledgeLevel = 'new' | 'learning' | 'familiar' | 'known';

/** How many terms in a group are at each level. */
export type KnowledgeCounts = Record<KnowledgeLevel, number>;

export type StudyCard = {
    id: number;
    term: string;
    definition: string;
    level?: KnowledgeLevel;
    starred?: boolean;
};

export type TestAttempt = {
    id: number;
    correct_count: number;
    question_count: number;
    taken_at: string | null;
};

export type StudySetSummary = {
    id: number;
    title: string;
    description: string | null;
    cards_count: number;
    vocabulary_count: number;
    last_score: TestAttempt | null;
    progress?: KnowledgeCounts;
};

export type CourseSummary = {
    id: number;
    name: string;
    description: string | null;
    units_count: number;
    sets_count: number;
    units: NamedRef[];
    progress?: KnowledgeCounts;
};

export type CourseDetail = {
    id: number;
    name: string;
    description: string | null;
};

export type CourseOption = NamedRef & {
    units: NamedRef[];
    vocabulary?: VocabularyOption[];
};

export type VocabularyOption = {
    id: number;
    term: string;
    definition: string;
    unit_id: number | null;
};

export type VocabularyWord = VocabularyOption & {
    date: string | null;
    memo: string | null;
    sets_count: number;
    level: KnowledgeLevel;
    starred: boolean;
};

/** A term in a deck: a card from a set ("c12") or a vocabulary word ("v5"). */
export type DeckCard = {
    id: string;
    term: string;
    definition: string;
    knowledge: { score: number; level: KnowledgeLevel };
    starred: boolean;
};

/** Something to study: a set, a course's vocabulary, or a saved course test. */
export type DeckInfo = {
    kind: 'set' | 'vocabulary' | 'course_test';
    title: string;
    breadcrumbs: { title: string; href: string }[];
    urls: {
        home: string;
        flashcards: string;
        learn: string;
        match: string;
        matchGames: string;
        games: string;
        test: string;
        results: string;
        attempts: string;
        grade: string;
    };
};

export type CourseTestSelection = {
    all: boolean;
    units: number[];
    sets: number[];
    vocabulary_units: number[];
    vocabulary_without_unit: boolean;
    // Vocabulary words that share a memo, such as "Vocab sheet 3".
    memos: string[];
    words: number[];
};

export type CourseTestSummary = {
    id: number;
    name: string;
    summary: string[];
    last_score: TestAttempt | null;
};

export type UnitWithSets = NamedRef & {
    sets: StudySetSummary[];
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

export type ReviewQuestion = {
    id: number;
    number: number;
    kind: QuestionKindName;
    // Null for tests taken before answers were saved.
    side: 'term' | 'definition' | null;
    term: string;
    definition: string;
    prompt: string | null;
    correct_answer: string | null;
    given_answer: string | null;
    // The student chose "I don't know". The term got a star.
    dont_know: boolean;
    shown_answer: string | null;
    options: string[] | null;
    correct: boolean;
    accepted_by_grader: boolean;
    // The term's key while it is still in the deck, for retesting it.
    item: string | null;
};
