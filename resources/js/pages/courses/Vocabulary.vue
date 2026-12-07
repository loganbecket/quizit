<script setup lang="ts">
import {
    Head,
    Link,
    router,
    setLayoutProps,
    useForm,
    usePage,
} from '@inertiajs/vue3';
import {
    ChartLine,
    History,
    Check,
    ClipboardCheck,
    FileInput,
    GalleryHorizontal,
    GraduationCap,
    ListFilter,
    Pencil,
    Plus,
    Puzzle,
    Search,
    Star,
    Trash2,
    X,
} from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import KnowledgeBadge from '@/components/KnowledgeBadge.vue';
import StarButton from '@/components/StarButton.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Label } from '@/components/ui/label';
import { libraryCrumb } from '@/lib/breadcrumbs';
import { knowledgeLevels } from '@/lib/knowledge';
import { detectSeparators, parseCards, scorePercent } from '@/lib/study';
import { store as storeTest } from '@/routes/course-tests';
import { show as showCourse } from '@/routes/courses';
import {
    destroy,
    flashcards,
    index,
    learn,
    match,
    recent,
    results,
    store,
    test,
    update,
} from '@/routes/vocabulary';
import type {
    KnowledgeLevel,
    NamedRef,
    TestAttempt,
    VocabularyWord,
} from '@/types';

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

// Adding words: typed in rows, or many pasted at once. The unit, date, and memo
// apply to every word added together.
const mode = ref<'one' | 'import'>('one');
const addForm = useForm({
    unit_id: null as number | null,
    date: '',
    memo: '',
    text: '',
});

type NewWordRow = { key: number; term: string; definition: string };

let nextRowKey = 1;
const newRow = (): NewWordRow => ({
    key: nextRowKey++,
    term: '',
    definition: '',
});
const rows = ref<NewWordRow[]>([newRow()]);
// Rows left blank are skipped, so an extra row never blocks adding the rest.
const filledRows = computed(() =>
    rows.value.filter((row) => row.term.trim() || row.definition.trim()),
);

function addRow(): void {
    const row = newRow();
    rows.value.push(row);
    void nextTick(() =>
        document.getElementById(`new-term-${row.key}`)?.focus(),
    );
}

function removeRow(key: number): void {
    rows.value = rows.value.filter((row) => row.key !== key);

    if (rows.value.length === 0) {
        rows.value = [newRow()];
    }
}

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
            ? filledRows.value.map((row) => ({
                  term: row.term,
                  definition: row.definition,
                  memo: addForm.memo,
              }))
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
                addForm.reset('memo', 'text');
                rows.value = [newRow()];
                void nextTick(() =>
                    document
                        .getElementById(`new-term-${rows.value[0].key}`)
                        ?.focus(),
                );
            },
        });
}

// The list: search, filter by unit and memo, and edit in place.
// The filters start from the page address, such as "?unit=3&level=learning&memo[]=Vocab+sheet+1",
// so a refresh, the back button, or a shared link keeps the same view.
const page = usePage();
const initialQuery = new URL(page.url, window.location.origin).searchParams;
const queryLevels = ['new', 'learning', 'familiar', 'known'];
const queryUnit = initialQuery.get('unit') ?? 'all';

const search = ref(initialQuery.get('q') ?? '');
const unitFilter = ref<string>(
    queryUnit === 'none' ||
        props.units.some((unit) => String(unit.id) === queryUnit)
        ? queryUnit
        : 'all',
);
const levelFilter = ref<string>(
    queryLevels.includes(initialQuery.get('level') ?? '')
        ? (initialQuery.get('level') as string)
        : 'all',
);

// The memo filter holds the memos to show. An empty string stands for words without a memo.
// The server may number the entries, as in "memo[0]=...&memo[1]=...".
const memoFilter = ref<string[]>(
    [...initialQuery.entries()]
        .filter(([key]) => /^memo\[\d*\]$/.test(key))
        .map(([, value]) => value),
);
const NO_MEMO = '';

const memoOptions = computed(() =>
    [
        ...new Set(
            props.words
                .map((word) => word.memo?.trim() ?? '')
                .filter((memo) => memo !== ''),
        ),
    ].sort((a, b) => a.localeCompare(b, undefined, { numeric: true })),
);
const hasWordsWithoutMemo = computed(() =>
    props.words.some((word) => !word.memo?.trim()),
);

const memoFilterLabel = computed(() => {
    if (memoFilter.value.length === 0) {
        return 'All memos';
    }

    if (memoFilter.value.length === 1) {
        return memoFilter.value[0] === NO_MEMO
            ? 'No memo'
            : memoFilter.value[0];
    }

    return `${memoFilter.value.length} memos`;
});

function toggleMemo(memo: string): void {
    memoFilter.value = memoFilter.value.includes(memo)
        ? memoFilter.value.filter((item) => item !== memo)
        : [...memoFilter.value, memo];
}

// Stars change on this page without a reload, so they live here, by word id.
const starred = ref<Record<number, boolean>>({});
// Levels can be set by hand on this page, so they live here too, by word id.
const levels = ref<Record<number, KnowledgeLevel>>({});
const starredOnly = ref(initialQuery.get('starred') === '1');

watch(
    () => props.words,
    (words) => {
        starred.value = Object.fromEntries(
            words.map((word) => [word.id, word.starred]),
        );
        levels.value = Object.fromEntries(
            words.map((word) => [word.id, word.level]),
        );
    },
    { immediate: true },
);

const starredCount = computed(
    () => Object.values(starred.value).filter(Boolean).length,
);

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

        const inMemo =
            memoFilter.value.length === 0 ||
            memoFilter.value.includes(word.memo?.trim() ?? NO_MEMO);

        return (
            inUnit &&
            inMemo &&
            (!starredOnly.value || starred.value[word.id]) &&
            (levelFilter.value === 'all' ||
                levels.value[word.id] === levelFilter.value) &&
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

// Words checked in the list, for a custom test. They stay checked when the filters change.
const chosenIds = ref<number[]>([]);
const chosenWords = computed(() =>
    props.words.filter((word) => chosenIds.value.includes(word.id)),
);

function toggleWord(word: VocabularyWord): void {
    chosenIds.value = chosenIds.value.includes(word.id)
        ? chosenIds.value.filter((id) => id !== word.id)
        : [...chosenIds.value, word.id];
}

// The box above the list checks or clears every word that the filters show.
const shownChosenState = computed<boolean | 'indeterminate'>(() => {
    const chosen = filteredWords.value.filter((word) =>
        chosenIds.value.includes(word.id),
    ).length;

    if (chosen === 0) {
        return false;
    }

    return chosen === filteredWords.value.length ? true : 'indeterminate';
});

function toggleShown(): void {
    const shownIds = filteredWords.value.map((word) => word.id);

    chosenIds.value =
        shownChosenState.value === true
            ? chosenIds.value.filter((id) => !shownIds.includes(id))
            : [...new Set([...chosenIds.value, ...shownIds])];
}

const testDialogOpen = ref(false);
const testForm = useForm({ name: '' });

function openTestDialog(): void {
    testForm.reset();
    testForm.clearErrors();
    testDialogOpen.value = true;
}

function createTest(): void {
    testForm
        .transform((data) => ({
            name: data.name,
            selection: {
                all: false,
                units: [],
                sets: [],
                vocabulary_units: [],
                vocabulary_without_unit: false,
                words: chosenWords.value.map((word) => word.id),
            },
        }))
        .submit(storeTest(props.course.id), {
            onSuccess: () => {
                testDialogOpen.value = false;
            },
        });
}

const testErrors = computed(
    () => testForm.errors as Record<string, string | undefined>,
);

// The word that the delete dialog asks about. The dialog is open while this is set.
const wordToDelete = ref<VocabularyWord | null>(null);
const isDeleting = ref(false);

function deleteWord(word: VocabularyWord): void {
    wordToDelete.value = word;
}

function confirmDelete(): void {
    const word = wordToDelete.value;

    if (!word) {
        return;
    }

    router.delete(destroy(word.id).url, {
        preserveScroll: true,
        onStart: () => (isDeleting.value = true),
        onSuccess: () => (wordToDelete.value = null),
        onFinish: () => (isDeleting.value = false),
    });
}

/**
 * Keep the page address in step with the filters, without reloading the page. Filters
 * left at their defaults stay out of the address.
 */
function filterUrl(): string {
    const query = new URLSearchParams();
    const text = search.value.trim();

    if (text) {
        query.set('q', text);
    }

    if (unitFilter.value !== 'all') {
        query.set('unit', unitFilter.value);
    }

    if (levelFilter.value !== 'all') {
        query.set('level', levelFilter.value);
    }

    for (const memo of memoFilter.value) {
        // PHP keeps only the last of repeated keys, so each memo is a list entry.
        query.append('memo[]', memo);
    }

    if (starredOnly.value) {
        query.set('starred', '1');
    }

    const queryString = query.toString();

    return `${window.location.pathname}${queryString ? `?${queryString}` : ''}`;
}

let urlTimer: ReturnType<typeof setTimeout> | undefined;

watch(
    [search, unitFilter, levelFilter, memoFilter, starredOnly],
    () => {
        // Typing in the search box updates the address once the typing pauses.
        clearTimeout(urlTimer);
        urlTimer = setTimeout(() => {
            const url = filterUrl();

            if (
                url !== `${window.location.pathname}${window.location.search}`
            ) {
                router.replace({
                    url,
                    preserveState: true,
                    preserveScroll: true,
                });
            }
        }, 300);
    },
    { deep: true },
);
</script>

<template>
    <Head :title="`Vocabulary: ${course.name}`" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-8 p-4 md:p-6">
        <Heading
            :title="`${course.name} vocabulary`"
            description="Words for the whole course. Study them here, add them to sets, or include them in course tests."
        />

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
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
                :href="words.length >= 2 ? learn(course.id).url : undefined"
                class="flex items-center gap-4 rounded-xl border bg-card p-5 shadow-xs transition"
                :class="
                    words.length >= 2
                        ? 'hover:border-primary/40 hover:shadow-md'
                        : 'opacity-50'
                "
            >
                <GraduationCap class="size-8 text-primary" />
                <div>
                    <p class="font-semibold">Learn</p>
                    <p class="text-sm text-muted-foreground">
                        Short rounds on what you know least.
                    </p>
                </div>
            </component>
            <component
                :is="words.length >= 2 ? Link : 'div'"
                :href="words.length >= 2 ? match(course.id).url : undefined"
                class="flex items-center gap-4 rounded-xl border bg-card p-5 shadow-xs transition"
                :class="
                    words.length >= 2
                        ? 'hover:border-primary/40 hover:shadow-md'
                        : 'opacity-50'
                "
            >
                <Puzzle class="size-8 text-primary" />
                <div>
                    <p class="font-semibold">Match</p>
                    <p class="text-sm text-muted-foreground">
                        Pair words with meanings against the clock.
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
            <component
                :is="words.length ? Link : 'div'"
                :href="words.length ? recent(course.id).url : undefined"
                class="flex items-center gap-4 rounded-xl border bg-card p-5 shadow-xs transition"
                :class="
                    words.length
                        ? 'hover:border-primary/40 hover:shadow-md'
                        : 'opacity-50'
                "
            >
                <History class="size-8 text-primary" />
                <div>
                    <p class="font-semibold">Last 15</p>
                    <p class="text-sm text-muted-foreground">
                        Study the 15 newest words.
                    </p>
                </div>
            </component>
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
                        Type words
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
            <div v-if="mode === 'one'" class="grid gap-2">
                <Label for="new-memo">Memo (optional)</Label>
                <textarea
                    id="new-memo"
                    v-model="addForm.memo"
                    rows="2"
                    :class="textareaClass"
                    placeholder="For example, Vocab sheet 21"
                />
            </div>
            <p class="-mt-2 text-sm text-muted-foreground">
                <template v-if="mode === 'one'">
                    The unit, date, and memo apply to every word below.
                </template>
                <template v-else>
                    The unit and date apply to every word in the list.
                </template>
            </p>

            <div v-if="mode === 'one'" class="grid gap-2">
                <div
                    class="hidden gap-3 text-sm font-medium sm:grid sm:grid-cols-[1fr_2fr_2.25rem]"
                >
                    <span>Term</span>
                    <span>Definition</span>
                </div>
                <div
                    v-for="(row, index) in rows"
                    :key="row.key"
                    class="grid grid-cols-[1fr_2.25rem] gap-2 sm:grid-cols-[1fr_2fr_2.25rem] sm:gap-3"
                >
                    <Input
                        :id="`new-term-${row.key}`"
                        v-model="row.term"
                        :required="index === 0 || !!row.definition.trim()"
                        :placeholder="
                            index === 0 ? 'For example, amicus' : 'Term'
                        "
                        :aria-label="`Term ${index + 1}`"
                    />
                    <Input
                        v-model="row.definition"
                        class="max-sm:col-start-1"
                        :required="index === 0 || !!row.term.trim()"
                        :placeholder="
                            index === 0 ? 'For example, friend' : 'Definition'
                        "
                        :aria-label="`Definition ${index + 1}`"
                    />
                    <Button
                        v-if="rows.length > 1"
                        type="button"
                        variant="ghost"
                        size="icon"
                        class="max-sm:col-start-2 max-sm:row-start-1"
                        :aria-label="`Remove word ${index + 1}`"
                        @click="removeRow(row.key)"
                    >
                        <X />
                    </Button>
                </div>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="justify-self-start"
                    aria-label="Add another word"
                    title="Add another word"
                    @click="addRow"
                >
                    <Plus />
                </Button>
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
                            ? filledRows.length > 1
                                ? `Add ${filledRows.length} words`
                                : 'Add word'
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
                    <select
                        v-model="levelFilter"
                        :class="selectBase"
                        class="w-40"
                        aria-label="Show words that you know this well"
                    >
                        <option value="all">Any knowledge</option>
                        <option
                            v-for="entry in knowledgeLevels"
                            :key="entry.level"
                            :value="entry.level"
                        >
                            {{ entry.label }}
                        </option>
                    </select>
                    <DropdownMenu v-if="memoOptions.length">
                        <DropdownMenuTrigger as-child>
                            <Button
                                variant="outline"
                                class="w-44 justify-start font-normal"
                                aria-label="Show words with these memos"
                            >
                                <ListFilter class="text-muted-foreground" />
                                <span class="truncate">{{
                                    memoFilterLabel
                                }}</span>
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent
                            align="end"
                            class="max-h-80 w-64 overflow-y-auto"
                        >
                            <DropdownMenuCheckboxItem
                                v-for="memo in memoOptions"
                                :key="memo"
                                :model-value="memoFilter.includes(memo)"
                                @update:model-value="toggleMemo(memo)"
                                @select.prevent
                            >
                                <span class="truncate">{{ memo }}</span>
                            </DropdownMenuCheckboxItem>
                            <DropdownMenuCheckboxItem
                                v-if="hasWordsWithoutMemo"
                                :model-value="memoFilter.includes(NO_MEMO)"
                                @update:model-value="toggleMemo(NO_MEMO)"
                                @select.prevent
                            >
                                No memo
                            </DropdownMenuCheckboxItem>
                            <template v-if="memoFilter.length">
                                <DropdownMenuSeparator />
                                <DropdownMenuItem @select="memoFilter = []">
                                    <X />
                                    Show all memos
                                </DropdownMenuItem>
                            </template>
                        </DropdownMenuContent>
                    </DropdownMenu>
                    <Button
                        :variant="starredOnly ? 'default' : 'outline'"
                        :disabled="!starredCount && !starredOnly"
                        :aria-pressed="starredOnly"
                        @click="starredOnly = !starredOnly"
                    >
                        <Star />
                        Starred ({{ starredCount }})
                    </Button>
                </div>
            </div>

            <div
                v-if="filteredWords.length"
                class="flex items-center justify-end gap-3 pr-[17px] text-right text-sm text-muted-foreground"
            >
                <span>
                    Check words to build a test from them.
                    <template v-if="filteredWords.length !== words.length">
                        Showing {{ filteredWords.length }} of
                        {{ words.length }}.
                    </template>
                </span>
                <Checkbox
                    :model-value="shownChosenState"
                    aria-label="Check every word shown"
                    @update:model-value="toggleShown"
                />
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
                        <span class="flex flex-col items-start gap-1">
                            <span class="font-medium">{{ word.term }}</span>
                            <KnowledgeBadge
                                v-model:level="levels[word.id]"
                                :item="`v${word.id}`"
                            />
                        </span>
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
                        <div class="flex items-center gap-1">
                            <StarButton
                                v-model="starred[word.id]"
                                :item="`v${word.id}`"
                            />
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
                            <Checkbox
                                class="ml-2"
                                :model-value="chosenIds.includes(word.id)"
                                :aria-label="`Choose ${word.term}`"
                                @update:model-value="toggleWord(word)"
                            />
                        </div>
                    </div>
                </li>
            </ul>
        </section>

        <div
            v-if="chosenWords.length"
            class="sticky bottom-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border bg-background/95 p-4 shadow-md backdrop-blur"
        >
            <p class="text-sm">
                <span class="font-semibold">
                    {{ chosenWords.length }}
                    {{ chosenWords.length === 1 ? 'word' : 'words' }} checked
                </span>
                <span
                    v-if="chosenWords.length < 2"
                    class="text-muted-foreground"
                >
                    · A test needs at least two.
                </span>
            </p>
            <div class="flex gap-2">
                <Button variant="ghost" @click="chosenIds = []">
                    <X />
                    Clear
                </Button>
                <Button
                    :disabled="chosenWords.length < 2"
                    @click="openTestDialog"
                >
                    <ClipboardCheck />
                    Create test
                </Button>
            </div>
        </div>

        <Dialog v-model:open="testDialogOpen">
            <DialogContent>
                <form class="grid gap-4" @submit.prevent="createTest">
                    <DialogHeader>
                        <DialogTitle>Create a test</DialogTitle>
                        <DialogDescription>
                            The test covers the {{ chosenWords.length }} words
                            that you checked. It appears with the course's other
                            tests.
                        </DialogDescription>
                    </DialogHeader>
                    <div class="grid gap-2">
                        <Label for="custom-test-name">Test name</Label>
                        <Input
                            id="custom-test-name"
                            v-model="testForm.name"
                            required
                            placeholder="For example, Vocab sheets 3 and 4"
                        />
                        <InputError
                            :message="
                                testErrors.name ??
                                testErrors.selection ??
                                testErrors['selection.words.0']
                            "
                        />
                    </div>
                    <DialogFooter>
                        <Button type="submit" :disabled="testForm.processing">
                            Create test
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog
            :open="wordToDelete !== null"
            @update:open="(open) => !open && (wordToDelete = null)"
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle
                        >Delete "{{ wordToDelete?.term }}"?</DialogTitle
                    >
                    <DialogDescription>
                        This removes the word from the course vocabulary.
                        <template v-if="wordToDelete?.sets_count">
                            It is also removed from
                            {{ wordToDelete.sets_count }}
                            {{
                                wordToDelete.sets_count === 1 ? 'set' : 'sets'
                            }}.
                        </template>
                        Past test scores stay.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="secondary">
                            Cancel
                        </Button>
                    </DialogClose>
                    <Button
                        type="button"
                        variant="destructive"
                        :disabled="isDeleting"
                        @click="confirmDelete"
                    >
                        <Spinner v-if="isDeleting" />
                        Delete word
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
