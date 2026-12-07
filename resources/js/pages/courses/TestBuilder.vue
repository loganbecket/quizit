<script setup lang="ts">
import { Head, Link, setLayoutProps, useForm } from '@inertiajs/vue3';
import { BookA, GraduationCap, Layers, ListChecks } from '@lucide/vue';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { libraryCrumb } from '@/lib/breadcrumbs';
import { show as showCourse } from '@/routes/courses';
import {
    create,
    edit,
    show as showTest,
    store,
    update,
} from '@/routes/course-tests';
import type { CourseTestSelection, NamedRef } from '@/types';

type BuilderSet = {
    id: number;
    title: string;
    cards_count: number;
    vocabulary_ids: number[];
};

type BuilderUnit = NamedRef & { sets: BuilderSet[] };

const props = defineProps<{
    course: NamedRef;
    units: BuilderUnit[];
    setsWithoutUnit: BuilderSet[];
    words: { id: number; unit_id: number | null }[];
    courseTest: { id: number } | null;
    initial: { name: string; selection: CourseTestSelection };
}>();

setLayoutProps({
    breadcrumbs: [
        libraryCrumb,
        { title: props.course.name, href: showCourse(props.course.id) },
        props.courseTest
            ? { title: 'Edit test', href: edit(props.courseTest.id) }
            : { title: 'New test', href: create(props.course.id) },
    ],
});

const form = useForm({
    name: props.initial.name,
    selection: { ...props.initial.selection } as CourseTestSelection,
});

// Words picked one by one on the vocabulary page. The builder can drop them or put them back.
const chosenWords = props.initial.selection.words.filter((id) =>
    props.words.some((word) => word.id === id),
);

function toggleChosenWords(): void {
    form.selection.words = form.selection.words.length ? [] : [...chosenWords];
}

const selection = computed(() => form.selection);
const allSets = computed(() => [
    ...props.units.flatMap((unit) => unit.sets),
    ...props.setsWithoutUnit,
]);

function wordsIn(unitId: number | null): number[] {
    return props.words
        .filter((word) => word.unit_id === unitId)
        .map((word) => word.id);
}

function toggleIn(list: number[], id: number): number[] {
    return list.includes(id)
        ? list.filter((item) => item !== id)
        : [...list, id];
}

// A whole unit, or the whole course, covers everything inside it.
const unitChosen = (unitId: number) =>
    selection.value.all || selection.value.units.includes(unitId);

const setChosen = (set: BuilderSet, unitId: number | null) =>
    selection.value.all ||
    (unitId !== null && selection.value.units.includes(unitId)) ||
    selection.value.sets.includes(set.id);

const unitVocabularyChosen = (unitId: number | null) =>
    selection.value.all ||
    (unitId === null
        ? selection.value.vocabulary_without_unit
        : selection.value.units.includes(unitId) ||
          selection.value.vocabulary_units.includes(unitId));

function toggleUnit(unit: BuilderUnit): void {
    const setIds = unit.sets.map((set) => set.id);

    form.selection.units = toggleIn(form.selection.units, unit.id);
    // The unit now covers its parts, so drop them as separate choices.
    form.selection.sets = form.selection.sets.filter(
        (id) => !setIds.includes(id),
    );
    form.selection.vocabulary_units = form.selection.vocabulary_units.filter(
        (id) => id !== unit.id,
    );
}

function toggleSet(set: BuilderSet): void {
    form.selection.sets = toggleIn(form.selection.sets, set.id);
}

function toggleUnitVocabulary(unitId: number | null): void {
    if (unitId === null) {
        form.selection.vocabulary_without_unit =
            !form.selection.vocabulary_without_unit;
    } else {
        form.selection.vocabulary_units = toggleIn(
            form.selection.vocabulary_units,
            unitId,
        );
    }
}

function chooseEverything(): void {
    form.selection = {
        all: true,
        units: [],
        sets: [],
        vocabulary_units: [],
        vocabulary_without_unit: false,
        words: [],
    };
}

function chooseAllVocabulary(): void {
    form.selection = {
        all: false,
        units: [],
        sets: [],
        vocabulary_units: props.units
            .map((unit) => unit.id)
            .filter((id) => wordsIn(id).length > 0),
        vocabulary_without_unit: wordsIn(null).length > 0,
        words: [],
    };
}

function clearAll(): void {
    form.selection = {
        all: false,
        units: [],
        sets: [],
        vocabulary_units: [],
        vocabulary_without_unit: false,
        words: [],
    };
}

// Count the terms the way the server will: each card once, and each word once even when
// a chosen set also includes it.
const counts = computed(() => {
    const unitOf = new Map<number, number | null>();
    props.units.forEach((unit) =>
        unit.sets.forEach((set) => unitOf.set(set.id, unit.id)),
    );
    props.setsWithoutUnit.forEach((set) => unitOf.set(set.id, null));

    const sets = allSets.value.filter((set) =>
        setChosen(set, unitOf.get(set.id) ?? null),
    );
    const words = new Set<number>();
    sets.forEach((set) => set.vocabulary_ids.forEach((id) => words.add(id)));
    props.words.forEach((word) => {
        if (
            unitVocabularyChosen(word.unit_id) ||
            selection.value.words.includes(word.id)
        ) {
            words.add(word.id);
        }
    });

    const cards = sets.reduce((sum, set) => sum + set.cards_count, 0);

    return { sets: sets.length, cards, words: words.size };
});

const termCount = computed(() => counts.value.cards + counts.value.words);

function plural(count: number, word: string): string {
    return `${count} ${word}${count === 1 ? '' : 's'}`;
}

function submit(): void {
    form.submit(
        props.courseTest ? update(props.courseTest.id) : store(props.course.id),
    );
}

const checkboxClass = 'size-4 shrink-0 accent-primary disabled:opacity-60';
</script>

<template>
    <Head :title="courseTest ? 'Edit test' : 'New test'" />

    <form
        class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6"
        @submit.prevent="submit"
    >
        <Heading
            :title="courseTest ? 'Edit test' : 'Build a test'"
            :description="`Choose what from ${course.name} the test covers. Whole units and the whole course include anything that you add to them later.`"
        />

        <div class="grid gap-2">
            <Label for="test-name">Test name</Label>
            <Input
                id="test-name"
                v-model="form.name"
                required
                placeholder="For example, Final exam or Unit 2 test"
            />
            <InputError :message="form.errors.name" />
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="text-sm text-muted-foreground">Quick picks:</span>
            <Button
                type="button"
                size="sm"
                variant="outline"
                @click="chooseEverything"
            >
                <GraduationCap />
                Everything (final exam)
            </Button>
            <Button
                type="button"
                size="sm"
                variant="outline"
                :disabled="words.length === 0"
                @click="chooseAllVocabulary"
            >
                <BookA />
                All vocabulary
            </Button>
            <Button type="button" size="sm" variant="ghost" @click="clearAll">
                Clear
            </Button>
        </div>

        <div class="grid gap-4 rounded-xl border bg-card p-4">
            <label
                class="flex cursor-pointer items-center gap-3 rounded-md p-2 font-semibold hover:bg-muted"
            >
                <input
                    type="checkbox"
                    :class="checkboxClass"
                    :checked="selection.all"
                    @change="selection.all ? clearAll() : chooseEverything()"
                />
                Everything in {{ course.name }}
            </label>

            <div
                v-for="unit in units"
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
                    <label
                        v-for="set in unit.sets"
                        :key="set.id"
                        class="flex cursor-pointer items-center gap-3 rounded-md px-2 py-1.5 text-sm hover:bg-muted"
                    >
                        <input
                            type="checkbox"
                            :class="checkboxClass"
                            :checked="setChosen(set, unit.id)"
                            :disabled="unitChosen(unit.id)"
                            @change="toggleSet(set)"
                        />
                        <span class="flex-1">{{ set.title }}</span>
                        <span class="text-xs text-muted-foreground">
                            {{ plural(set.cards_count, 'card') }}
                            <template v-if="set.vocabulary_ids.length">
                                + {{ set.vocabulary_ids.length }} vocab
                            </template>
                        </span>
                    </label>
                    <label
                        v-if="wordsIn(unit.id).length"
                        class="flex cursor-pointer items-center gap-3 rounded-md px-2 py-1.5 text-sm hover:bg-muted"
                    >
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
                            {{ plural(wordsIn(unit.id).length, 'word') }}
                        </span>
                    </label>
                    <p
                        v-if="!unit.sets.length && !wordsIn(unit.id).length"
                        class="px-2 py-1.5 text-sm text-muted-foreground"
                    >
                        Nothing in this unit yet.
                    </p>
                </div>
            </div>

            <div
                v-if="setsWithoutUnit.length || wordsIn(null).length"
                class="grid gap-1 border-t pt-3"
            >
                <p class="p-2 font-medium">Not in a unit</p>
                <div class="ml-7 grid gap-0.5">
                    <label
                        v-for="set in setsWithoutUnit"
                        :key="set.id"
                        class="flex cursor-pointer items-center gap-3 rounded-md px-2 py-1.5 text-sm hover:bg-muted"
                    >
                        <input
                            type="checkbox"
                            :class="checkboxClass"
                            :checked="setChosen(set, null)"
                            :disabled="selection.all"
                            @change="toggleSet(set)"
                        />
                        <span class="flex-1">{{ set.title }}</span>
                        <span class="text-xs text-muted-foreground">
                            {{ plural(set.cards_count, 'card') }}
                            <template v-if="set.vocabulary_ids.length">
                                + {{ set.vocabulary_ids.length }} vocab
                            </template>
                        </span>
                    </label>
                    <label
                        v-if="wordsIn(null).length"
                        class="flex cursor-pointer items-center gap-3 rounded-md px-2 py-1.5 text-sm hover:bg-muted"
                    >
                        <input
                            type="checkbox"
                            :class="checkboxClass"
                            :checked="unitVocabularyChosen(null)"
                            :disabled="selection.all"
                            @change="toggleUnitVocabulary(null)"
                        />
                        <BookA class="size-4 text-muted-foreground" />
                        <span class="flex-1">Vocabulary without a unit</span>
                        <span class="text-xs text-muted-foreground">
                            {{ plural(wordsIn(null).length, 'word') }}
                        </span>
                    </label>
                </div>
            </div>

            <div v-if="chosenWords.length" class="grid gap-1 border-t pt-3">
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
                    <span class="flex-1"
                        >Words chosen on the vocabulary page</span
                    >
                    <span class="text-xs font-normal text-muted-foreground">
                        {{ plural(chosenWords.length, 'word') }}
                    </span>
                </label>
            </div>
        </div>

        <InputError :message="form.errors.selection" />

        <div
            class="sticky bottom-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border bg-background/95 p-4 shadow-md backdrop-blur"
        >
            <p class="text-sm">
                <span class="font-semibold">{{
                    plural(termCount, 'term')
                }}</span>
                <span class="text-muted-foreground">
                    · {{ plural(counts.sets, 'set') }},
                    {{ plural(counts.words, 'vocabulary word') }}
                </span>
            </p>
            <div class="flex gap-2">
                <Button
                    v-if="courseTest"
                    type="button"
                    variant="ghost"
                    as-child
                >
                    <Link :href="showTest(courseTest.id)">Cancel</Link>
                </Button>
                <Button
                    type="submit"
                    :disabled="form.processing || termCount < 2"
                >
                    Save test
                </Button>
            </div>
        </div>
    </form>
</template>
