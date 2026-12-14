<script setup lang="ts">
import { BookA, Layers, ListChecks, StickyNote } from '@lucide/vue';
import { computed } from 'vue';
import { emptySelection, memoGroups } from '@/lib/testSelection';
import type { PickerData, PickerSet, PickerUnit } from '@/lib/testSelection';
import type { CourseTestSelection } from '@/types';

// A checklist of a course's content: everything, units and their sets, and vocabulary by
// unit or by memo. A whole unit, or the whole course, covers everything inside it.
const props = defineProps<{
    data: PickerData;
    // Words picked one by one on the vocabulary page, which the student can drop or put back.
    chosenWords?: number[];
}>();

const selection = defineModel<CourseTestSelection>('selection', {
    required: true,
});

const memos = computed(() => memoGroups(props.data.words));

function wordsIn(unitId: number | null): number {
    return props.data.words.filter((word) => word.unit_id === unitId).length;
}

function toggleIn<T>(list: T[], item: T): T[] {
    return list.includes(item)
        ? list.filter((other) => other !== item)
        : [...list, item];
}

function change(changes: Partial<CourseTestSelection>): void {
    selection.value = { ...selection.value, ...changes };
}

const unitChosen = (unitId: number) =>
    selection.value.all || selection.value.units.includes(unitId);

const setChosen = (set: PickerSet, unitId: number | null) =>
    selection.value.all ||
    (unitId !== null && selection.value.units.includes(unitId)) ||
    selection.value.sets.includes(set.id);

const unitVocabularyChosen = (unitId: number | null) =>
    selection.value.all ||
    (unitId === null
        ? selection.value.vocabulary_without_unit
        : selection.value.units.includes(unitId) ||
          selection.value.vocabulary_units.includes(unitId));

const memoChosen = (memo: string) =>
    selection.value.all || selection.value.memos.includes(memo);

function toggleEverything(): void {
    selection.value = { ...emptySelection(), all: !selection.value.all };
}

function toggleUnit(unit: PickerUnit): void {
    const setIds = unit.sets.map((set) => set.id);

    // The unit now covers its parts, so drop them as separate choices.
    change({
        units: toggleIn(selection.value.units, unit.id),
        sets: selection.value.sets.filter((id) => !setIds.includes(id)),
        vocabulary_units: selection.value.vocabulary_units.filter(
            (id) => id !== unit.id,
        ),
    });
}

function toggleUnitVocabulary(unitId: number | null): void {
    if (unitId === null) {
        change({
            vocabulary_without_unit: !selection.value.vocabulary_without_unit,
        });
    } else {
        change({
            vocabulary_units: toggleIn(
                selection.value.vocabulary_units,
                unitId,
            ),
        });
    }
}

function toggleChosenWords(): void {
    change({
        words: selection.value.words.length
            ? []
            : [...(props.chosenWords ?? [])],
    });
}

function plural(count: number, word: string): string {
    return `${count} ${word}${count === 1 ? '' : 's'}`;
}

const checkboxClass = 'size-4 shrink-0 accent-primary disabled:opacity-60';
const rowClass =
    'flex cursor-pointer items-center gap-3 rounded-md px-2 py-1.5 text-sm hover:bg-muted';
</script>

<template>
    <div class="grid gap-4">
        <label
            class="flex cursor-pointer items-center gap-3 rounded-md p-2 font-semibold hover:bg-muted"
        >
            <input
                type="checkbox"
                :class="checkboxClass"
                :checked="selection.all"
                @change="toggleEverything"
            />
            Everything in {{ data.course.name }}
        </label>

        <div
            v-for="unit in data.units"
            :key="unit.id"
            class="grid gap-1 border-t pt-3"
        >
            <label
                class="flex cursor-pointer items-center gap-3 rounded-md p-2 font-medium hover:bg-muted"
            >
                <input
                    type="checkbox"
                    :class="checkboxClass"
                    :checked="unitChosen(unit.id)"
                    :disabled="selection.all"
                    @change="toggleUnit(unit)"
                />
                <Layers class="size-4 text-muted-foreground" />
                All of {{ unit.name }}
            </label>
            <div class="ml-7 grid gap-0.5">
                <label v-for="set in unit.sets" :key="set.id" :class="rowClass">
                    <input
                        type="checkbox"
                        :class="checkboxClass"
                        :checked="setChosen(set, unit.id)"
                        :disabled="unitChosen(unit.id)"
                        @change="
                            change({ sets: toggleIn(selection.sets, set.id) })
                        "
                    />
                    <span class="flex-1">{{ set.title }}</span>
                    <span class="text-xs text-muted-foreground">
                        {{ plural(set.cards_count, 'card') }}
                        <template v-if="set.vocabulary_ids.length">
                            + {{ set.vocabulary_ids.length }} vocab
                        </template>
                    </span>
                </label>
                <label v-if="wordsIn(unit.id)" :class="rowClass">
                    <input
                        type="checkbox"
                        :class="checkboxClass"
                        :checked="unitVocabularyChosen(unit.id)"
                        :disabled="unitChosen(unit.id)"
                        @change="toggleUnitVocabulary(unit.id)"
                    />
                    <BookA class="size-4 text-muted-foreground" />
                    <span class="flex-1">{{ unit.name }} vocabulary</span>
                    <span class="text-xs text-muted-foreground">
                        {{ plural(wordsIn(unit.id), 'word') }}
                    </span>
                </label>
                <p
                    v-if="!unit.sets.length && !wordsIn(unit.id)"
                    class="px-2 py-1.5 text-sm text-muted-foreground"
                >
                    Nothing in this unit yet.
                </p>
            </div>
        </div>

        <div
            v-if="data.setsWithoutUnit.length || wordsIn(null)"
            class="grid gap-1 border-t pt-3"
        >
            <p class="p-2 font-medium">
                {{
                    data.units.length ? 'Not in a unit' : 'Sets and vocabulary'
                }}
            </p>
            <div class="ml-7 grid gap-0.5">
                <label
                    v-for="set in data.setsWithoutUnit"
                    :key="set.id"
                    :class="rowClass"
                >
                    <input
                        type="checkbox"
                        :class="checkboxClass"
                        :checked="setChosen(set, null)"
                        :disabled="selection.all"
                        @change="
                            change({ sets: toggleIn(selection.sets, set.id) })
                        "
                    />
                    <span class="flex-1">{{ set.title }}</span>
                    <span class="text-xs text-muted-foreground">
                        {{ plural(set.cards_count, 'card') }}
                        <template v-if="set.vocabulary_ids.length">
                            + {{ set.vocabulary_ids.length }} vocab
                        </template>
                    </span>
                </label>
                <label v-if="wordsIn(null)" :class="rowClass">
                    <input
                        type="checkbox"
                        :class="checkboxClass"
                        :checked="unitVocabularyChosen(null)"
                        :disabled="selection.all"
                        @change="toggleUnitVocabulary(null)"
                    />
                    <BookA class="size-4 text-muted-foreground" />
                    <span class="flex-1">{{
                        data.units.length
                            ? 'Vocabulary without a unit'
                            : 'All vocabulary'
                    }}</span>
                    <span class="text-xs text-muted-foreground">
                        {{ plural(wordsIn(null), 'word') }}
                    </span>
                </label>
            </div>
        </div>

        <div v-if="memos.length" class="grid gap-1 border-t pt-3">
            <p class="p-2 font-medium">Vocabulary by memo</p>
            <div class="ml-7 grid gap-0.5 sm:grid-cols-2">
                <label
                    v-for="group in memos"
                    :key="group.memo"
                    :class="rowClass"
                >
                    <input
                        type="checkbox"
                        :class="checkboxClass"
                        :checked="memoChosen(group.memo)"
                        :disabled="selection.all"
                        @change="
                            change({
                                memos: toggleIn(selection.memos, group.memo),
                            })
                        "
                    />
                    <StickyNote class="size-4 shrink-0 text-muted-foreground" />
                    <span class="min-w-0 flex-1 truncate">{{
                        group.memo
                    }}</span>
                    <span class="text-xs text-muted-foreground">
                        {{ plural(group.count, 'word') }}
                    </span>
                </label>
            </div>
        </div>

        <div v-if="chosenWords?.length" class="grid gap-1 border-t pt-3">
            <label
                class="flex cursor-pointer items-center gap-3 rounded-md p-2 font-medium hover:bg-muted"
            >
                <input
                    type="checkbox"
                    :class="checkboxClass"
                    :checked="selection.all || selection.words.length > 0"
                    :disabled="selection.all"
                    @change="toggleChosenWords"
                />
                <ListChecks class="size-4 text-muted-foreground" />
                <span class="flex-1">Words chosen on the vocabulary page</span>
                <span class="text-xs font-normal text-muted-foreground">
                    {{ plural(chosenWords.length, 'word') }}
                </span>
            </label>
        </div>
    </div>
</template>
