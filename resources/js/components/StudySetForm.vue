<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, FileInput, Plus, Trash2 } from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import VocabularyPicker from '@/components/VocabularyPicker.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { detectSeparators, parseCards } from '@/lib/study';
import type { CardSeparator, LineSeparator } from '@/lib/study';
import { show, store, update } from '@/routes/sets';
import type { CardDraft, CourseOption, StudyCard, StudySet } from '@/types';

const props = defineProps<{
    studySet?: StudySet;
    cards?: StudyCard[];
    courses: CourseOption[];
    courseId?: number | null;
    unitId?: number | null;
    vocabularyWordIds?: number[];
}>();

const selectClass =
    'border-input dark:bg-input/30 h-9 w-full rounded-md border bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm';

const textareaClass =
    'placeholder:text-muted-foreground dark:bg-input/30 border-input w-full min-w-0 rounded-md border bg-transparent px-3 py-2 text-base shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] md:text-sm';

let nextKey = 0;

function makeDraft(term = '', definition = ''): CardDraft {
    nextKey += 1;

    return { key: nextKey, term, definition };
}

const form = useForm({
    title: props.studySet?.title ?? '',
    description: props.studySet?.description ?? '',
    course_id: (props.studySet?.course?.id ?? props.courseId ?? null) as
        | number
        | null,
    unit_id: (props.studySet?.unit?.id ?? props.unitId ?? null) as
        | number
        | null,
    vocabulary_word_ids: [...(props.vocabularyWordIds ?? [])],
    cards: props.cards?.length
        ? props.cards.map((card) => makeDraft(card.term, card.definition))
        : [makeDraft(), makeDraft()],
});

const chosenCourse = computed(() =>
    props.courses.find((course) => course.id === form.course_id),
);

const unitsForCourse = computed(() => chosenCourse.value?.units ?? []);

const courseVocabulary = computed(() => chosenCourse.value?.vocabulary ?? []);

function chooseCourse(value: string): void {
    form.course_id = value === '' ? null : Number(value);
    form.vocabulary_word_ids = form.vocabulary_word_ids.filter((id) =>
        courseVocabulary.value.some((word) => word.id === id),
    );

    if (!unitsForCourse.value.some((unit) => unit.id === form.unit_id)) {
        form.unit_id = null;
    }
}

const errors = computed(
    () => form.errors as Record<string, string | undefined>,
);

const cardsError = computed(() => {
    if (errors.value.cards) {
        return errors.value.cards;
    }

    const firstCardError = Object.keys(errors.value).find((key) =>
        key.startsWith('cards.'),
    );

    return firstCardError ? errors.value[firstCardError] : undefined;
});

const vocabularyError = computed(() => {
    const key = Object.keys(errors.value).find((name) =>
        name.startsWith('vocabulary_word_ids'),
    );

    return key ? errors.value[key] : undefined;
});

const showImport = ref(false);
const importText = ref('');
const cardSeparator = ref<CardSeparator | 'auto'>('auto');
const lineSeparator = ref<LineSeparator | 'auto'>('auto');

const detected = computed(() => detectSeparators(importText.value));

const usedCardSeparator = computed<CardSeparator>(() =>
    cardSeparator.value === 'auto'
        ? detected.value.cardSeparator
        : cardSeparator.value,
);

const usedLineSeparator = computed<LineSeparator>(() =>
    lineSeparator.value === 'auto'
        ? detected.value.lineSeparator
        : lineSeparator.value,
);

const importedCards = computed(() =>
    parseCards(
        importText.value,
        usedCardSeparator.value,
        usedLineSeparator.value,
    ),
);

const cardSeparatorLabels: Record<CardSeparator, string> = {
    tab: 'Tab',
    comma: 'Comma',
    dash: 'Dash ( - )',
};

const lineSeparatorLabels: Record<LineSeparator, string> = {
    newline: 'New line',
    semicolon: 'Semicolon',
};

const cardSeparatorOptions: {
    value: CardSeparator | 'auto';
    label: string;
}[] = [
    { value: 'auto', label: 'Auto-detect' },
    { value: 'tab', label: cardSeparatorLabels.tab },
    { value: 'comma', label: cardSeparatorLabels.comma },
    { value: 'dash', label: cardSeparatorLabels.dash },
];

const lineSeparatorOptions: {
    value: LineSeparator | 'auto';
    label: string;
}[] = [
    { value: 'auto', label: 'Auto-detect' },
    { value: 'newline', label: lineSeparatorLabels.newline },
    { value: 'semicolon', label: lineSeparatorLabels.semicolon },
];

const detectedNames: Record<CardSeparator | LineSeparator, string> = {
    tab: 'tab',
    comma: 'comma',
    dash: 'dash',
    newline: 'new line',
    semicolon: 'semicolon',
};

function optionLabel(
    value: string,
    detectedLabel: string,
    label: string,
): string {
    return value === 'auto' && importText.value.trim() !== ''
        ? `${label}: ${detectedLabel}`
        : label;
}

function addImportedCards(): void {
    const drafts = importedCards.value.map((card) =>
        makeDraft(card.term, card.definition),
    );
    const keptCards = form.cards.filter(
        (card) => card.term.trim() !== '' || card.definition.trim() !== '',
    );

    form.cards = [...keptCards, ...drafts];
    importText.value = '';
    showImport.value = false;
}

async function addCard(): Promise<void> {
    form.cards.push(makeDraft());
    await nextTick();
    document
        .getElementById(`card-term-${form.cards[form.cards.length - 1].key}`)
        ?.focus();
}

function removeCard(index: number): void {
    form.cards.splice(index, 1);
}

function moveCard(index: number, offset: number): void {
    const target = index + offset;

    if (target < 0 || target >= form.cards.length) {
        return;
    }

    const [card] = form.cards.splice(index, 1);
    form.cards.splice(target, 0, card);
}

function submit(): void {
    form.transform((data) => ({
        ...data,
        // Blank rows are left over from the starting rows. They are not cards.
        cards: data.cards
            .filter(
                ({ term, definition }) =>
                    term.trim() !== '' || definition.trim() !== '',
            )
            .map(({ term, definition }) => ({ term, definition })),
    }));

    form.submit(props.studySet ? update(props.studySet.id) : store(), {
        preserveScroll: true,
    });
}
</script>

<template>
    <form class="flex flex-col gap-6" @submit.prevent="submit">
        <div class="grid gap-4">
            <div class="grid gap-2">
                <Label for="title">Title</Label>
                <Input
                    id="title"
                    v-model="form.title"
                    placeholder="For example, Latin unit 3 vocabulary"
                    required
                />
                <InputError :message="form.errors.title" />
            </div>

            <div class="grid gap-2">
                <Label for="description">Description (optional)</Label>
                <textarea
                    id="description"
                    v-model="form.description"
                    rows="2"
                    :class="textareaClass"
                    placeholder="What is this set for?"
                />
                <InputError :message="form.errors.description" />
            </div>

            <div v-if="courses.length" class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="course">Course (optional)</Label>
                    <select
                        id="course"
                        :class="selectClass"
                        :value="form.course_id ?? ''"
                        @change="
                            chooseCourse(
                                ($event.target as HTMLSelectElement).value,
                            )
                        "
                    >
                        <option value="">Not in a course</option>
                        <option
                            v-for="course in courses"
                            :key="course.id"
                            :value="course.id"
                        >
                            {{ course.name }}
                        </option>
                    </select>
                    <InputError :message="form.errors.course_id" />
                </div>

                <div class="grid gap-2">
                    <Label for="unit">Unit (optional)</Label>
                    <select
                        id="unit"
                        :class="selectClass"
                        :value="form.unit_id ?? ''"
                        :disabled="form.course_id === null"
                        @change="
                            form.unit_id =
                                ($event.target as HTMLSelectElement).value ===
                                ''
                                    ? null
                                    : Number(
                                          ($event.target as HTMLSelectElement)
                                              .value,
                                      )
                        "
                    >
                        <option value="">No unit</option>
                        <option
                            v-for="unit in unitsForCourse"
                            :key="unit.id"
                            :value="unit.id"
                        >
                            {{ unit.name }}
                        </option>
                    </select>
                    <InputError :message="form.errors.unit_id" />
                </div>
            </div>
        </div>

        <section
            v-if="courseVocabulary.length"
            class="grid gap-3 rounded-xl border bg-muted/30 p-4"
        >
            <div>
                <h2 class="text-lg font-semibold">
                    Vocabulary from {{ chosenCourse?.name }}
                    <span class="font-normal text-muted-foreground">
                        ({{ form.vocabulary_word_ids.length }} chosen)
                    </span>
                </h2>
                <p class="text-sm text-muted-foreground">
                    Chosen words show up in this set's flashcards and tests,
                    along with its cards.
                </p>
            </div>
            <VocabularyPicker
                v-model="form.vocabulary_word_ids"
                :words="courseVocabulary"
                :units="unitsForCourse"
                :preferred-unit-id="form.unit_id"
            />
            <InputError :message="vocabularyError" />
        </section>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-semibold">
                Cards
                <span class="text-sm font-normal text-muted-foreground">
                    ({{ form.cards.length }})
                </span>
            </h2>
            <Button
                type="button"
                variant="outline"
                @click="showImport = !showImport"
            >
                <FileInput />
                Import from text
            </Button>
        </div>

        <div
            v-if="showImport"
            class="grid gap-4 rounded-xl border bg-muted/40 p-4"
        >
            <div class="grid gap-2">
                <Label for="import-text">Paste your terms</Label>
                <p class="text-sm text-muted-foreground">
                    Copy rows from Word, Excel, Google Docs, or a text file. Put
                    one card on each line.
                </p>
                <textarea
                    id="import-text"
                    v-model="importText"
                    rows="8"
                    :class="textareaClass"
                    placeholder="Word 1&#9;Definition 1&#10;Word 2&#9;Definition 2"
                />
            </div>

            <div class="flex flex-wrap gap-6 text-sm">
                <fieldset class="grid gap-2">
                    <legend class="mb-1 font-medium">
                        Between term and definition
                    </legend>
                    <label
                        v-for="option in cardSeparatorOptions"
                        :key="option.value"
                        class="flex items-center gap-2"
                    >
                        <input
                            v-model="cardSeparator"
                            type="radio"
                            name="card-separator"
                            :value="option.value"
                        />
                        {{
                            optionLabel(
                                option.value,
                                detectedNames[detected.cardSeparator],
                                option.label,
                            )
                        }}
                    </label>
                </fieldset>
                <fieldset class="grid gap-2">
                    <legend class="mb-1 font-medium">Between cards</legend>
                    <label
                        v-for="option in lineSeparatorOptions"
                        :key="option.value"
                        class="flex items-center gap-2"
                    >
                        <input
                            v-model="lineSeparator"
                            type="radio"
                            name="line-separator"
                            :value="option.value"
                        />
                        {{
                            optionLabel(
                                option.value,
                                detectedNames[detected.lineSeparator],
                                option.label,
                            )
                        }}
                    </label>
                </fieldset>
            </div>

            <div class="flex items-center gap-3">
                <Button
                    type="button"
                    :disabled="importedCards.length === 0"
                    @click="addImportedCards"
                >
                    Add {{ importedCards.length }}
                    {{ importedCards.length === 1 ? 'card' : 'cards' }}
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    @click="showImport = false"
                >
                    Cancel
                </Button>
            </div>
        </div>

        <InputError :message="cardsError" />

        <ol class="flex flex-col gap-3">
            <li
                v-for="(card, index) in form.cards"
                :key="card.key"
                class="rounded-xl border bg-card p-4"
            >
                <div class="mb-3 flex items-center justify-between">
                    <span class="text-sm font-medium text-muted-foreground">
                        {{ index + 1 }}
                    </span>
                    <div class="flex items-center gap-1">
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            :disabled="index === 0"
                            aria-label="Move card up"
                            @click="moveCard(index, -1)"
                        >
                            <ArrowUp />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            :disabled="index === form.cards.length - 1"
                            aria-label="Move card down"
                            @click="moveCard(index, 1)"
                        >
                            <ArrowDown />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            aria-label="Delete card"
                            @click="removeCard(index)"
                        >
                            <Trash2 />
                        </Button>
                    </div>
                </div>
                <div class="grid gap-3 md:grid-cols-2">
                    <div class="grid gap-1">
                        <textarea
                            :id="`card-term-${card.key}`"
                            v-model="card.term"
                            rows="1"
                            :class="[
                                textareaClass,
                                'field-sizing-content resize-none',
                            ]"
                            placeholder="Term"
                            :aria-invalid="!!errors[`cards.${index}.term`]"
                        />
                        <span
                            class="text-xs tracking-wide text-muted-foreground uppercase"
                            >Term</span
                        >
                    </div>
                    <div class="grid gap-1">
                        <textarea
                            v-model="card.definition"
                            rows="1"
                            :class="[
                                textareaClass,
                                'field-sizing-content resize-none',
                            ]"
                            placeholder="Definition"
                            :aria-invalid="
                                !!errors[`cards.${index}.definition`]
                            "
                        />
                        <span
                            class="text-xs tracking-wide text-muted-foreground uppercase"
                            >Definition</span
                        >
                    </div>
                </div>
            </li>
        </ol>

        <Button
            type="button"
            variant="outline"
            class="h-14 border-dashed"
            @click="addCard"
        >
            <Plus />
            Add a card
        </Button>

        <div
            class="sticky bottom-0 flex items-center gap-3 border-t bg-background/95 py-4 backdrop-blur"
        >
            <Button type="submit" size="lg" :disabled="form.processing">
                {{ studySet ? 'Save changes' : 'Create set' }}
            </Button>
            <Button
                v-if="studySet"
                as-child
                type="button"
                variant="ghost"
                size="lg"
            >
                <Link :href="show(studySet.id)">Cancel</Link>
            </Button>
        </div>
    </form>
</template>
