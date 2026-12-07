import { store } from '@/routes/study-events';
import { postJson } from '@/lib/http';
import type { KnowledgeLevel } from '@/types';

export type StudyEventInput = {
    /** The deck key, such as "c12" or "v5". */
    item: string;
    source: 'flashcards' | 'learn';
    kind?: string | null;
    correct: boolean;
};

export type KnowledgeUpdate = Record<
    string,
    { score: number; level: KnowledgeLevel }
>;

/**
 * Record how the student did on some terms, and get back how well they know each one now.
 * A failed request is ignored: studying goes on, and only that bit of evidence is lost.
 */
export async function recordStudyEvents(
    events: StudyEventInput[],
): Promise<KnowledgeUpdate> {
    try {
        const result = await postJson<{ knowledge: KnowledgeUpdate }>(
            store.url(),
            { events },
        );

        return result.knowledge;
    } catch {
        return {};
    }
}
