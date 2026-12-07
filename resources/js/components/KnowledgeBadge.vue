<script setup lang="ts">
import { Check, ChevronDown } from '@lucide/vue';
import { computed, ref } from 'vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { postJson } from '@/lib/http';
import { knowledgeLevel, knowledgeLevels } from '@/lib/knowledge';
import { level as setLevelRoute } from '@/routes/study-events';
import type { KnowledgeLevel } from '@/types';

/**
 * A colored dot and label for how well the student knows a term. With an `item`, it is
 * also a menu that sets the level by hand, such as to undo a mistaken "still learning".
 */
const props = defineProps<{
    /** The deck key, such as "c12" or "v5". Leave it out for a badge that only shows. */
    item?: string;
}>();

const level = defineModel<KnowledgeLevel>('level', { required: true });
const isSaving = ref(false);

const info = computed(() => knowledgeLevel(level.value));

async function choose(next: KnowledgeLevel): Promise<void> {
    if (!props.item || next === level.value) {
        return;
    }

    const previous = level.value;
    level.value = next;
    isSaving.value = true;

    try {
        const result = await postJson<{
            knowledge: { level: KnowledgeLevel };
        }>(setLevelRoute.url(), { item: props.item, level: next });
        level.value = result.knowledge.level;
    } catch {
        level.value = previous;
    } finally {
        isSaving.value = false;
    }
}
</script>

<template>
    <DropdownMenu v-if="item">
        <DropdownMenuTrigger
            class="-mx-1.5 inline-flex items-center gap-1.5 rounded-md px-1.5 py-0.5 text-xs whitespace-nowrap text-muted-foreground transition hover:bg-muted hover:text-foreground"
            :class="isSaving ? 'opacity-60' : ''"
            :title="`${info.description}. Click to change.`"
            :aria-label="`Known: ${info.label}. Change`"
        >
            <span class="size-2 shrink-0 rounded-full" :class="info.dotClass" />
            {{ info.label }}
            <ChevronDown class="size-3" />
        </DropdownMenuTrigger>
        <DropdownMenuContent align="start" class="w-64">
            <DropdownMenuLabel>How well do you know it?</DropdownMenuLabel>
            <DropdownMenuSeparator />
            <DropdownMenuItem
                v-for="entry in knowledgeLevels"
                :key="entry.level"
                class="items-start gap-2"
                @select="choose(entry.level)"
            >
                <span
                    class="mt-1.5 size-2 shrink-0 rounded-full"
                    :class="entry.dotClass"
                />
                <span class="grid flex-1">
                    <span>{{ entry.label }}</span>
                    <span class="text-xs text-muted-foreground">
                        {{ entry.description }}
                    </span>
                </span>
                <Check
                    v-if="entry.level === level"
                    class="mt-0.5 size-4 shrink-0"
                />
            </DropdownMenuItem>
            <DropdownMenuSeparator />
            <p class="px-2 py-1.5 text-xs text-muted-foreground">
                Later tests and learn mode still move the level.
            </p>
        </DropdownMenuContent>
    </DropdownMenu>
    <span
        v-else
        class="inline-flex items-center gap-1.5 text-xs whitespace-nowrap text-muted-foreground"
        :title="info.description"
    >
        <span class="size-2 shrink-0 rounded-full" :class="info.dotClass" />
        {{ info.label }}
    </span>
</template>
