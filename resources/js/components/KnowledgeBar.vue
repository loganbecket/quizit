<script setup lang="ts">
import { computed } from 'vue';
import { knowledgeLevels } from '@/lib/knowledge';
import type { KnowledgeCounts } from '@/types';

/**
 * A bar split by how well the student knows a group of terms, best first, with a short
 * count underneath, such as "12 of 40 known".
 */
const props = withDefaults(
    defineProps<{
        counts: KnowledgeCounts;
        showLegend?: boolean;
    }>(),
    { showLegend: false },
);

const total = computed(() =>
    Object.values(props.counts).reduce((sum, count) => sum + count, 0),
);
// Best first, so the bar fills from the left as terms become known.
const segments = computed(() =>
    [...knowledgeLevels]
        .reverse()
        .map((entry) => ({ ...entry, count: props.counts[entry.level] }))
        .filter((entry) => entry.count > 0),
);
const summary = computed(() =>
    segments.value
        .map((entry) => `${entry.count} ${entry.label.toLowerCase()}`)
        .join(', '),
);
</script>

<template>
    <div v-if="total" class="grid gap-1.5">
        <div
            class="flex h-2 gap-0.5 overflow-hidden rounded-full"
            role="img"
            :aria-label="summary"
            :title="summary"
        >
            <div
                v-for="entry in segments"
                :key="entry.level"
                :class="entry.dotClass"
                :style="{ width: `${(entry.count / total) * 100}%` }"
            />
        </div>
        <div
            v-if="showLegend"
            class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground"
        >
            <span
                v-for="entry in segments"
                :key="entry.level"
                class="flex items-center gap-1.5"
            >
                <span class="size-2 rounded-full" :class="entry.dotClass" />
                {{ entry.count }} {{ entry.label.toLowerCase() }}
            </span>
        </div>
        <span v-else class="text-xs text-muted-foreground">
            {{ counts.known }} of {{ total }} known
        </span>
    </div>
</template>
