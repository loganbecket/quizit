<script setup lang="ts">
import { Search } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { NamedRef, VocabularyOption } from '@/types';

/**
 * A checklist of a course's vocabulary, grouped by unit, for choosing the words that a
 * set includes.
 */
const props = defineProps<{
    words: VocabularyOption[];
    units: NamedRef[];
    preferredUnitId?: number | null;
}>();

const selected = defineModel<number[]>({ required: true });

const search = ref('');

const groups = computed(() => {
    const query = search.value.trim().toLowerCase();
    const matches = (word: VocabularyOption) =>
        query === '' ||
        word.term.toLowerCase().includes(query) ||
        word.definition.toLowerCase().includes(query);

    const unitGroups = props.units.map((unit) => ({
        key: `unit-${unit.id}`,
        unitId: unit.id as number | null,
        name: unit.name,
        words: props.words.filter(
            (word) => word.unit_id === unit.id && matches(word),
        ),
    }));
    const loose = {
        key: 'none',
        unitId: null as number | null,
        name: 'No unit',
        words: props.words.filter(
            (word) => word.unit_id === null && matches(word),
        ),
    };

    return [...unitGroups, loose]
        .filter((group) => group.words.length > 0)
        .sort(
            (a, b) =>
                Number(b.unitId === props.preferredUnitId) -
                Number(a.unitId === props.preferredUnitId),
        );
});

function isSelected(id: number): boolean {
    return selected.value.includes(id);
}

function toggle(id: number): void {
    selected.value = isSelected(id)
        ? selected.value.filter((selectedId) => selectedId !== id)
        : [...selected.value, id];
}

function allSelected(words: VocabularyOption[]): boolean {
    return words.every((word) => isSelected(word.id));
}

function toggleGroup(words: VocabularyOption[]): void {
    const ids = words.map((word) => word.id);

    selected.value = allSelected(words)
        ? selected.value.filter((id) => !ids.includes(id))
        : [...new Set([...selected.value, ...ids])];
}
</script>

<template>
    <div class="grid gap-3">
        <div class="relative">
            <Search
                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
            />
            <Input
                v-model="search"
                class="pl-9"
                placeholder="Search the vocabulary"
                aria-label="Search the vocabulary"
            />
        </div>

        <div class="grid max-h-96 gap-4 overflow-y-auto rounded-xl border p-3">
            <p v-if="groups.length === 0" class="text-sm text-muted-foreground">
                No words match.
            </p>
            <div v-for="group in groups" :key="group.key" class="grid gap-1">
                <div class="flex items-center justify-between gap-2">
                    <h4 class="text-sm font-semibold">
                        {{ group.name }}
                        <span class="font-normal text-muted-foreground">
                            ({{ group.words.length }})
                        </span>
                    </h4>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        @click="toggleGroup(group.words)"
                    >
                        {{
                            allSelected(group.words)
                                ? 'Clear these'
                                : 'Select these'
                        }}
                    </Button>
                </div>
                <label
                    v-for="word in group.words"
                    :key="word.id"
                    class="flex cursor-pointer items-start gap-3 rounded-md px-2 py-1.5 text-sm hover:bg-muted"
                >
                    <input
                        type="checkbox"
                        class="mt-0.5 size-4 accent-primary"
                        :checked="isSelected(word.id)"
                        @change="toggle(word.id)"
                    />
                    <span class="min-w-0">
                        <span class="font-medium">{{ word.term }}</span>
                        <span class="text-muted-foreground">
                            · {{ word.definition }}</span
                        >
                    </span>
                </label>
            </div>
        </div>
    </div>
</template>
