<script setup lang="ts">
import { Head, Link, router, setLayoutProps, useForm } from '@inertiajs/vue3';
import {
    ChartLine,
    Check,
    ClipboardCheck,
    FileInput,
    GalleryHorizontal,
    Pencil,
    Plus,
    Search,
    Trash2,
    X,
} from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { libraryCrumb } from '@/lib/breadcrumbs';
import { detectSeparators, parseCards, scorePercent } from '@/lib/study';
import { show as showCourse } from '@/routes/courses';
import {
    destroy,
    flashcards,
    index,
    results,
    store,
    test,
    update,
} from '@/routes/vocabulary';
import type { NamedRef, TestAttempt, VocabularyWord } from '@/types';

const props = defineProps<{
    course: NamedRef;
    units: NamedRef[];
    words: VocabularyWord[];
    testCount: number;
    lastScore: TestAttempt | null;
}>();

setLayoutProps({
    breadcrumbs: [
        libraryCrumb,
        { title: props.course.name, href: showCourse(props.course.id) },
        { title: 'Vocabulary', href: index(props.course.id) },
    ],
});

const selectBase =
    'border-input dark:bg-input/30 h-9 rounded-md border bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm';
const selectClass = `${selectBase} w-full`;
const textareaClass =
    'placeholder:text-muted-foreground dark:bg-input/30 border-input w-full min-w-0 rounded-md border bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] md:text-sm';

// Adding words: one at a time, or many pasted at once.
const mode = ref<'one' | 'import'>('one');
const addForm = useForm({
    unit_id: null as number | null,
    date: '',
    term: '',
    definition: '',
    memo: '',
    text: '',
});

const detected = computed(() => detectSeparators(addForm.text));
const imported = computed(() =>
    parseCards(
        addForm.text,
        detected.value.cardSeparator,
        detected.value.lineSeparator,
    ),
);

const addErrors = computed(
    () => addForm.errors as Record<string, string | undefined>,
);
const firstAddError = computed(() => {
    const key = Object.keys(addErrors.value)[0];

    return key ? addErrors.value[key] : undefined;
});

function addWords(): void {
    const words =
        mode.value === 'one'
            ? [
                  {
                      term: addForm.term,
                      definition: addForm.definition,
                      memo: addForm.memo,
                  },
              ]
            : imported.value;

    addForm
        .transform((data) => ({
            unit_id: data.unit_id,
            date: data.date || null,
            words,
        }))
        .submit(store(props.course.id), {
            preserveScroll: true,
            onSuccess: () => {
                addForm.reset('term', 'definition', 'memo', 'text');
                document.getElementById('new-term')?.focus();
            },
        });
}

// The list: search, filter by unit, and edit in place.
const search = ref('');
const unitFilter = ref<string>('all');

const unitName = (id: number | null) =>
    props.units.find((unit) => unit.id === id)?.name ?? 'No unit';

const filteredWords = computed(() => {
    const query = search.value.trim().toLowerCase();

    return props.words.filter((word) => {
        const inUnit =
            unitFilter.value === 'all' ||
            (unitFilter.value === 'none'
                ? word.unit_id === null
                : word.unit_id === Number(unitFilter.value));

        return (
            inUnit &&
            (query === '' ||
                word.term.toLowerCase().includes(query) ||
                word.definition.toLowerCase().includes(query) ||
                (word.memo ?? '').toLowerCase().includes(query))
        );
    });
});

const editingId = ref<number | null>(null);
const editForm = useForm({
    term: '',
    definition: '',
    date: '',
    memo: '',
    unit_id: null as number | null,
});

const dateFormat = new Intl.DateTimeFormat(undefined, {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
});

function formatDate(date: string): string {
    // The date has no time, so read it as local noon to keep the same day everywhere.
    return dateFormat.format(new Date(`${date}T12:00:00`));
}

async function startEdit(word: VocabularyWord): Promise<void> {
    editingId.value = word.id;
    editForm.term = word.term;
    editForm.definition = word.definition;
    editForm.date = word.date ?? '';
    editForm.memo = word.memo ?? '';
    editForm.unit_id = word.unit_id;
    editForm.clearErrors();
    await nextTick();
    document.getElementById(`edit-term-${word.id}`)?.focus();
}

function saveEdit(word: VocabularyWord): void {
    editForm.transform((data) => ({ ...data, date: data.date || null }));
    editForm.submit(update(word.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingId.value = null;
        },
    });
}

function deleteWord(word: VocabularyWord): void {
    const inSets =
        word.sets_count > 0
            ? ` It is also removed from ${word.sets_count} ${word.sets_count === 1 ? 'set' : 'sets'}.`
            : '';

    if (window.confirm(`Delete "${word.term}"?${inSets}`)) {
        router.delete(destroy(word.id).url, { preserveScroll: true });
    }
}
</script>

<template>
    <Head :title="`Vocabulary: ${course.name}`" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-8 p-4 md:p-6">
        <Heading
            :title="`${course.name} vocabulary`"
            description="Words for the whole course. Study them here, add them to sets, or include them in course tests."
        />

        <div class="grid gap-4 sm:grid-cols-3">
            <component
                :is="words.length ? Link : 'div'"
                :href="words.length ? flashcards(course.id).url : undefined"
                class="flex items-center gap-4 rounded-xl border bg-card p-5 shadow-xs transition"
                :class="
                    words.length
                        ? 'hover:border-primary/40 hover:shadow-md'
                        : 'opacity-50'
                "
            >
                <GalleryHorizontal class="size-8 text-primary" />
                <div>
                    <p class="font-semibold">Flashcards</p>
                    <p class="text-sm text-muted-foreground">
                        Review every word.
                    </p>
                </div>
            </component>
            <component
                :is="words.length >= 2 ? Link : 'div'"
                :href="words.length >= 2 ? test(course.id).url : undefined"
                class="flex items-center gap-4 rounded-xl border bg-card p-5 shadow-xs transition"
                :class="
                    words.length >= 2
                        ? 'hover:border-primary/40 hover:shadow-md'
                        : 'opacity-50'
                "
            >
                <ClipboardCheck class="size-8 text-primary" />
                <div>
                    <p class="font-semibold">Practice test</p>
                    <p class="text-sm text-muted-foreground">
                        Test yourself on all the words.
                    </p>
                </div>
            </component>
            <Link
                :href="results(course.id)"
                class="flex items-center gap-4 rounded-xl border bg-card p-5 shadow-xs transition hover:border-primary/40 hover:shadow-md"
            >
                <ChartLine class="size-8 text-primary" />
                <div>
                    <p class="font-semibold">Results</p>
                    <p class="text-sm text-muted-foreground">
                        <template v-if="lastScore">
                            {{ testCount }}
                            {{ testCount === 1 ? 'test' : 'tests' }}, last score
                            {{ scorePercent(lastScore) }}%.
                        </template>
                        <template v-else>No tests taken yet.</template>
                    </p>
                </div>
            </Link>
        </div>

        <form
            class="grid gap-4 rounded-xl border bg-muted/30 p-4"
            @submit.prevent="addWords"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-semibold">Add words</h2>
                <div class="flex gap-1 rounded-lg border bg-background p-1">
                    <Button
                        type="button"
                        size="sm"
                        :variant="mode === 'one' ? 'default' : 'ghost'"
                        @click="mode = 'one'"
                    >
                        <Plus />
                        One word
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        :variant="mode === 'import' ? 'default' : 'ghost'"
                        @click="mode = 'import'"
                    >
                        <FileInput />
                        Import a list
                    </Button>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="new-unit">Unit (optional)</Label>
                    <select
                        id="new-unit"
                        v-model="addForm.unit_id"
                        :class="selectClass"
                    >
                        <option :value="null">No unit</option>
                        <option
                            v-for="unit in units"
                            :key="unit.id"
                            :value="unit.id"
                        >
                            {{ unit.name }}
                        </option>
                    </select>
                </div>
                <div class="grid gap-2">
                    <Label for="new-date">Date (optional)</Label>
                    <Input id="new-date" v-model="addForm.date" type="date" />
                </div>
            </div>
            <p
                v-if="mode === 'import'"
                class="-mt-2 text-sm text-muted-foreground"
            >
                The unit and date apply to every word in the list.
            </p>

            <div
                v-if="mode === 'one'"
                class="grid gap-3 sm:grid-cols-[1fr_2fr]"
            >
                <div class="grid gap-2">
                    <Label for="new-term">Term</Label>
                    <Input
                        id="new-term"
                        v-model="addForm.term"
                        required
                        placeholder="For example, amicus"
                    />
                </div>
                <div class="grid gap-2">
                    <Label for="new-definition">Definition</Label>
                    <Input
                        id="new-definition"
                        v-model="addForm.definition"
                        required
                        placeholder="For example, friend"
                    />
                </div>
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="new-memo">Memo (optional)</Label>
                    <textarea
                        id="new-memo"
                        v-model="addForm.memo"
                        rows="2"
                        :class="textareaClass"
                        placeholder="For example, a note from class or an example sentence"
                    />
                </div>
            </div>

            <div v-else class="grid gap-2">
                <Label for="import-text">
                    Paste one word per line, with the term and definition
                    separated by a tab, comma, or dash
                </Label>
                <textarea
                    id="import-text"
                    v-model="addForm.text"
                    rows="6"
                    :class="textareaClass"
                    placeholder="amicus - friend&#10;aqua - water"
                />
                <p class="text-sm text-muted-foreground">
                    {{ imported.length }}
                    {{ imported.length === 1 ? 'word' : 'words' }} found.
                </p>
            </div>

            <InputError :message="firstAddError" />

            <div>
                <Button
                    type="submit"
                    :disabled="
                        addForm.processing ||
                        (mode === 'import' && imported.length === 0)
                    "
                >
                    <Plus />
                    {{
                        mode === 'one'
                            ? 'Add word'
                            : `Add ${imported.length} ${imported.length === 1 ? 'word' : 'words'}`
                    }}
                </Button>
            </div>
        </form>

        <section class="grid gap-3">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <h2 class="text-lg font-semibold">
                    Words ({{ words.length }})
                </h2>
                <div class="flex flex-wrap gap-2">
                    <div class="relative">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="search"
                            class="w-56 pl-9"
                            placeholder="Search"
                            aria-label="Search the words"
                        />
                    </div>
                    <select
                        v-model="unitFilter"
                        :class="selectBase"
                        class="w-44"
                        aria-label="Show words from"
                    >
                        <option value="all">All units</option>
                        <option
                            v-for="unit in units"
                            :key="unit.id"
                            :value="String(unit.id)"
                        >
                            {{ unit.name }}
                        </option>
                        <option value="none">No unit</option>
                    </select>
                </div>
            </div>

            <p
                v-if="words.length === 0"
                class="rounded-xl border border-dashed p-8 text-center text-muted-foreground"
            >
                No words yet. Add some above.
            </p>
            <p
                v-else-if="filteredWords.length === 0"
                class="text-sm text-muted-foreground"
            >
                No words match.
            </p>

            <ul class="grid gap-2">
                <li
                    v-for="word in filteredWords"
                    :key="word.id"
                    class="rounded-xl border bg-card p-4"
                >
                    <form
                        v-if="editingId === word.id"
                        class="grid gap-3"
                        @submit.prevent="saveEdit(word)"
                    >
                        <div class="grid gap-3 sm:grid-cols-[1fr_2fr]">
                            <Input
                                :id="`edit-term-${word.id}`"
                                v-model="editForm.term"
                                aria-label="Term"
                                required
                            />
                            <Input
                                v-model="editForm.definition"
                                aria-label="Definition"
                                required
                            />
                        </div>
                        <textarea
                            v-model="editForm.memo"
                            rows="2"
                            :class="textareaClass"
                            aria-label="Memo"
                            placeholder="Memo (optional)"
                        />
                        <div class="flex flex-wrap items-center gap-2">
                            <Input
                                v-model="editForm.date"
                                type="date"
                                class="w-44"
                                aria-label="Date"
                            />
                            <select
                                v-model="editForm.unit_id"
                                :class="selectBase"
                                class="w-48"
                                aria-label="Unit"
                            >
                                <option :value="null">No unit</option>
                                <option
                                    v-for="unit in units"
                                    :key="unit.id"
                                    :value="unit.id"
                                >
                                    {{ unit.name }}
                                </option>
                            </select>
                            <Button
                                type="submit"
                                size="sm"
                                :disabled="editForm.processing"
                            >
                                <Check />
                                Save
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                variant="ghost"
                                @click="editingId = null"
                            >
                                <X />
                                Cancel
                            </Button>
                        </div>
                        <InputError
                            :message="
                                editForm.errors.term ??
                                editForm.errors.definition ??
                                editForm.errors.date ??
                                editForm.errors.memo ??
                                editForm.errors.unit_id
                            "
                        />
                    </form>

                    <div
                        v-else
                        class="grid items-start gap-2 md:grid-cols-[1fr_2fr_auto] md:gap-6"
                    >
                        <span class="font-medium">{{ word.term }}</span>
                        <span class="text-muted-foreground">
                            {{ word.definition }}
                            <span
                                v-if="word.memo"
                                class="mt-1 block text-sm whitespace-pre-line text-foreground/80 italic"
                                >{{ word.memo }}</span
                            >
                            <span class="mt-1 block text-xs">
                                <template v-if="word.date"
                                    >{{ formatDate(word.date) }} ·
                                </template>
                                {{ unitName(word.unit_id) }}
                                <template v-if="word.sets_count">
                                    · in {{ word.sets_count }}
                                    {{ word.sets_count === 1 ? 'set' : 'sets' }}
                                </template>
                            </span>
                        </span>
                        <div class="flex gap-1">
                            <Button
                                variant="ghost"
                                size="icon"
                                class="size-8"
                                :aria-label="`Edit ${word.term}`"
                                @click="startEdit(word)"
                            >
                                <Pencil />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon"
                                class="size-8"
                                :aria-label="`Delete ${word.term}`"
                                @click="deleteWord(word)"
                            >
                                <Trash2 />
                            </Button>
                        </div>
                    </div>
                </li>
            </ul>
        </section>
    </div>
</template>
