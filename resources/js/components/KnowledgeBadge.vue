<script setup lang="ts">
import { computed } from 'vue';
import { knowledgeLevel } from '@/lib/knowledge';
import type { KnowledgeLevel } from '@/types';

/**
 * A colored dot and label for how well the student knows a term.
 */
const props = defineProps<{
    level: KnowledgeLevel;
}>();

const info = computed(() => knowledgeLevel(props.level));
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 text-xs whitespace-nowrap text-muted-foreground"
        :title="info.description"
    >
        <span class="size-2 shrink-0 rounded-full" :class="info.dotClass" />
        {{ info.label }}
    </span>
</template>
