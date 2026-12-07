<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useSlots } from 'vue';
import KnowledgeBar from '@/components/KnowledgeBar.vue';
import { scorePercent } from '@/lib/study';
import { show } from '@/routes/sets';
import type { StudySetSummary } from '@/types';

/**
 * A set in a grid. Buttons in the `actions` slot sit in the card's top-right corner.
 */
defineProps<{
    studySet: StudySetSummary;
}>();

const slots = useSlots();
</script>

<template>
    <div class="relative">
        <Link
            :href="show(studySet.id)"
            class="flex h-full flex-col gap-3 rounded-xl border bg-card p-5 shadow-xs transition hover:border-primary/40 hover:shadow-md"
        >
            <h3
                class="line-clamp-2 font-semibold"
                :class="slots.actions ? 'pr-8' : ''"
            >
                {{ studySet.title }}
            </h3>
            <p
                v-if="studySet.description"
                class="line-clamp-2 text-sm text-muted-foreground"
            >
                {{ studySet.description }}
            </p>
            <KnowledgeBar
                v-if="studySet.progress"
                class="mt-auto"
                :counts="studySet.progress"
            />
            <div
                class="flex items-center justify-between text-sm text-muted-foreground"
                :class="studySet.progress ? '' : 'mt-auto'"
            >
                <span>
                    {{ studySet.cards_count }}
                    {{ studySet.cards_count === 1 ? 'card' : 'cards' }}
                    <template v-if="studySet.vocabulary_count">
                        + {{ studySet.vocabulary_count }} vocab
                    </template>
                </span>
                <span v-if="studySet.last_score">
                    Last test: {{ scorePercent(studySet.last_score) }}%
                </span>
            </div>
        </Link>
        <div v-if="slots.actions" class="absolute top-3 right-3">
            <slot name="actions" />
        </div>
    </div>
</template>
