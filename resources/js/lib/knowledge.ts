import type { KnowledgeLevel } from '@/types';

/**
 * Labels and colors for how well a term is known, from least to best.
 */
export const knowledgeLevels: {
    level: KnowledgeLevel;
    label: string;
    description: string;
    dotClass: string;
}[] = [
    {
        level: 'new',
        label: 'New',
        description: 'Not studied yet',
        dotClass: 'bg-muted-foreground/40',
    },
    {
        level: 'learning',
        label: 'Learning',
        description: 'Missed recently or rarely right',
        dotClass: 'bg-red-500',
    },
    {
        level: 'familiar',
        label: 'Familiar',
        description: 'Mostly right, but not proven yet',
        dotClass: 'bg-amber-500',
    },
    {
        level: 'known',
        label: 'Known',
        description: 'Right again and again',
        dotClass: 'bg-green-600',
    },
];

export function knowledgeLevel(level: KnowledgeLevel) {
    return knowledgeLevels.find((entry) => entry.level === level)!;
}
