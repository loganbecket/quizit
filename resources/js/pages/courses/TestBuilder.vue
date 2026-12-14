<script setup lang="ts">
import { Head, Link, setLayoutProps, useForm } from '@inertiajs/vue3';
import { BookA, GraduationCap } from '@lucide/vue';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import TestContentPicker from '@/components/TestContentPicker.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { libraryCrumb } from '@/lib/breadcrumbs';
import { countTerms, emptySelection } from '@/lib/testSelection';
import type {
    PickerData,
    PickerSet,
    PickerUnit,
    PickerWord,
} from '@/lib/testSelection';
import { show as showCourse } from '@/routes/courses';
import {
    create,
    edit,
    show as showTest,
    store,
    update,
} from '@/routes/course-tests';
import type { CourseTestSelection, NamedRef } from '@/types';

const props = defineProps<{
    course: NamedRef;
    units: PickerUnit[];
    setsWithoutUnit: PickerSet[];
    words: PickerWord[];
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
    selection: { ...emptySelection(), ...props.initial.selection },
});

const pickerData = computed<PickerData>(() => ({
    course: props.course,
    units: props.units,
    setsWithoutUnit: props.setsWithoutUnit,
    words: props.words,
}));

// Words picked one by one on the vocabulary page. The builder can drop them or put them back.
const chosenWords = props.initial.selection.words.filter((id) =>
    props.words.some((word) => word.id === id),
);

function wordsIn(unitId: number | null): number {
    return props.words.filter((word) => word.unit_id === unitId).length;
}

function chooseEverything(): void {
    form.selection = { ...emptySelection(), all: true };
}

function chooseAllVocabulary(): void {
    form.selection = {
        ...emptySelection(),
        vocabulary_units: props.units
            .map((unit) => unit.id)
            .filter((id) => wordsIn(id) > 0),
        vocabulary_without_unit: wordsIn(null) > 0,
    };
}

function clearAll(): void {
    form.selection = emptySelection();
}

const counts = computed(() => countTerms(pickerData.value, form.selection));
const termCount = computed(() => counts.value.total);

function plural(count: number, word: string): string {
    return `${count} ${word}${count === 1 ? '' : 's'}`;
}

function submit(): void {
    form.submit(
        props.courseTest ? update(props.courseTest.id) : store(props.course.id),
    );
}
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

        <div class="flat-panel grid gap-2">
            <Label for="test-name">Test name</Label>
            <Input id="test-name" v-model="form.name" required />
            <InputError :message="form.errors.name" />
        </div>

        <div class="flat-panel flex flex-wrap items-center gap-2">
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

        <TestContentPicker
            v-model:selection="form.selection"
            :data="pickerData"
            :chosen-words="chosenWords"
            class="rounded-xl border bg-card p-4"
        />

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
