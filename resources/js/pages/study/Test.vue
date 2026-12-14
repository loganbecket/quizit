<script setup lang="ts">
import { Head, Link, router, setLayoutProps } from '@inertiajs/vue3';
import { CircleHelp, ClipboardList, Star } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { xsrfToken } from '@/lib/http';
import { knowledgeLevels } from '@/lib/knowledge';
import { pickFocused } from '@/lib/study';
import {
    buildQuestions,
    evenMix,
    groupQuestions,
    isCorrect,
    mixCounts,
    questionKinds,
} from '@/lib/testQuestions';
import type {
    AnswerMode,
    AnswerSide,
    Question,
    QuestionKind,
    QuestionMix,
} from '@/lib/testQuestions';
import { deckCrumbs } from '@/lib/breadcrumbs';
import { celebrate } from '@/lib/confetti';
import type { DeckCard, DeckInfo } from '@/types';

const props = defineProps<{
    deck: DeckInfo;
    cards: DeckCard[];
    // Keys of the terms to test, such as the ones missed last time. Empty means all of them.
    focus: string[];
}>();

// "?reason=missed" marks a retake of the terms missed last time.
const isRetake =
    new URLSearchParams(window.location.search).get('reason') === 'missed';
// "?starred=1" opens the test on the starred terms only.
const starredOnly = ref(
    new URLSearchParams(window.location.search).get('starred') === '1',
);
const focusCards = computed(() =>
    props.focus.length
        ? props.cards.filter((card) => props.focus.includes(card.id))
        : props.cards,
);
const starredCount = computed(
    () => focusCards.value.filter((card) => card.starred).length,
);
const testCards = computed(() =>
    starredOnly.value && starredCount.value >= 2
        ? focusCards.value.filter((card) => card.starred)
        : focusCards.value,
);

setLayoutProps({
    breadcrumbs: deckCrumbs(props.deck, {
        title:
            props.deck.kind === 'course_test' ? 'Take test' : 'Practice test',
        href: props.deck.urls.test,
    }),
});

const settingsKey = 'quizit.test-settings';
const allKinds = questionKinds.map(({ kind }) => kind);

function loadSettings(): { answerSide: AnswerMode; mix: QuestionMix } {
    try {
        const saved = JSON.parse(localStorage.getItem(settingsKey) ?? '{}');
        const answerSide: AnswerMode = ['definition', 'both'].includes(
            saved.answerSide,
        )
            ? saved.answerSide
            : 'term';

        if (saved.mix && typeof saved.mix === 'object') {
            const mix = Object.fromEntries(
                allKinds.map((kind) => [
                    kind,
                    Math.min(100, Math.max(0, Number(saved.mix[kind]) || 0)),
                ]),
            ) as QuestionMix;

            if (allKinds.some((kind) => mix[kind] > 0)) {
                return { answerSide, mix: balanceMix(mix) };
            }
        }

        // Settings saved before the sliders listed the kinds that were turned on.
        if (Array.isArray(saved.kinds) && saved.kinds.length) {
            const kinds = allKinds.filter((kind) => saved.kinds.includes(kind));

            if (kinds.length) {
                return {
                    answerSide,
                    mix: balanceMix(
                        Object.fromEntries(
                            allKinds.map((kind) => [
                                kind,
                                kinds.includes(kind) ? 1 : 0,
                            ]),
                        ) as QuestionMix,
                    ),
                };
            }
        }

        return { answerSide, mix: { ...evenMix } };
    } catch {
        return { answerSide: 'term', mix: { ...evenMix } };
    }
}

/**
 * Scale a mix so that its sliders add up to exactly 100.
 */
function balanceMix(mix: QuestionMix): QuestionMix {
    const total = allKinds.reduce((sum, kind) => sum + mix[kind], 0);

    if (total === 0) {
        return { ...evenMix };
    }

    const balanced = Object.fromEntries(
        allKinds.map((kind) => [kind, Math.round((mix[kind] / total) * 100)]),
    ) as QuestionMix;
    const largest = [...allKinds].sort((a, b) => balanced[b] - balanced[a])[0];
    balanced[largest] +=
        100 - allKinds.reduce((sum, kind) => sum + balanced[kind], 0);

    return balanced;
}

const savedSettings = loadSettings();
const answerSide = ref<AnswerMode>(savedSettings.answerSide);
const mix = ref<QuestionMix>(savedSettings.mix);
const questionLimit = ref<number>(testCards.value.length);
const questions = ref<Question[]>([]);
const answers = ref<Record<string, string>>({});
// Questions where the student chose "I don't know". They count as wrong, and their terms get a star.
const dontKnow = ref<Record<string, boolean>>({});
// The value of "I don't know" in a matching question's list. No answer can equal it.
const DONT_KNOW = '\u0000dont-know';
// Once submitted, the answers are locked while the test is saved and the review page opens.
const isSubmitted = ref(false);
const isGrading = ref(false);
// Typed answers that the local model accepted although they don't match exactly.
const acceptedByGrader = ref<Record<string, boolean>>({});
const isStarted = ref(false);

watch(
    [answerSide, mix],
    () => {
        localStorage.setItem(
            settingsKey,
            JSON.stringify({ answerSide: answerSide.value, mix: mix.value }),
        );
    },
    { deep: true },
);

watch(
    () => testCards.value.length,
    (count) => {
        questionLimit.value = count;
    },
);

const plannedCounts = computed(() =>
    mixCounts(Math.min(questionLimit.value, testCards.value.length), mix.value),
);

const questionLimitOptions = computed(() => {
    const options = [10, 20, 30].filter(
        (count) => count < testCards.value.length,
    );

    return [...options, testCards.value.length];
});

// For example, "So far: 12 learning, 4 familiar, 2 known, and 82 new."
const levelSummary = computed(() => {
    const parts = knowledgeLevels
        .map(({ level, label }) => ({
            count: testCards.value.filter(
                (card) => card.knowledge.level === level,
            ).length,
            label: label.toLowerCase(),
        }))
        .filter(({ count }) => count > 0)
        .map(({ count, label }) => `${count} ${label}`);

    if (parts.length === 0) {
        return '';
    }

    const list =
        parts.length === 1
            ? parts[0]
            : `${parts.slice(0, -1).join(', ')}${parts.length > 2 ? ',' : ''} and ${parts.at(-1)}`;

    return `So far: ${list}.`;
});

const blocks = computed(() => groupQuestions(questions.value));

const questionNumbers = computed(() => {
    const numbers: Record<string, number> = {};
    questions.value.forEach((question, index) => {
        numbers[question.key] = index + 1;
    });

    return numbers;
});

const answeredCount = computed(
    () =>
        questions.value.filter(
            (question) =>
                dontKnow.value[question.key] === true ||
                (answers.value[question.key] ?? '').trim() !== '',
        ).length,
);

const allAnswered = computed(
    () =>
        questions.value.length > 0 &&
        answeredCount.value === questions.value.length,
);

const answerModes: { mode: AnswerMode; label: string }[] = [
    { mode: 'term', label: 'Term' },
    { mode: 'definition', label: 'Definition' },
    { mode: 'both', label: 'Both' },
];

// Each question shows one side and asks for the other.
const promptLabel = (side: AnswerSide) =>
    side === 'term' ? 'Definition' : 'Term';

const answerLabel = (side: AnswerSide) =>
    side === 'term' ? 'Term' : 'Definition';

/**
 * Move one slider and share the rest of the 100 among the others, keeping
 * their proportions. If the others are all at zero, they share it evenly.
 */
function setMix(kind: QuestionKind, value: number): void {
    const others = allKinds.filter((candidate) => candidate !== kind);
    const othersTotal = others.reduce(
        (sum, candidate) => sum + mix.value[candidate],
        0,
    );
    const rest = 100 - value;
    const next = { ...mix.value, [kind]: value };

    others.forEach((candidate) => {
        next[candidate] =
            othersTotal === 0
                ? rest / others.length
                : (mix.value[candidate] / othersTotal) * rest;
    });

    const rounded = Object.fromEntries(
        allKinds.map((candidate) => [candidate, Math.round(next[candidate])]),
    ) as QuestionMix;
    const largestOther = [...others].sort((a, b) => rounded[b] - rounded[a])[0];
    rounded[largestOther] +=
        100 - allKinds.reduce((sum, candidate) => sum + rounded[candidate], 0);

    mix.value = rounded;
}

function countLabel(count: number): string {
    return `${count} ${count === 1 ? 'question' : 'questions'}`;
}

function startTest(cards: DeckCard[], limit: number): void {
    questions.value = buildQuestions(
        // A shorter test favors the terms that the student knows least.
        pickFocused(cards, limit),
        props.cards,
        {
            answerMode: answerSide.value,
            mix: mix.value,
        },
    );
    answers.value = {};
    dontKnow.value = {};
    acceptedByGrader.value = {};
    isSubmitted.value = false;
    isStarted.value = true;
    window.scrollTo({ top: 0 });
}

// A retake of missed terms skips setup and uses the last test's settings.
if (isRetake && props.focus.length && testCards.value.length) {
    startTest(testCards.value, testCards.value.length);
}

function setAnswer(question: Question, answer: string): void {
    if (isSubmitted.value) {
        return;
    }

    if (answer === DONT_KNOW) {
        chooseDontKnow(question);

        return;
    }

    answers.value[question.key] = answer;
    delete dontKnow.value[question.key];
}

function chooseDontKnow(question: Question): void {
    if (!isSubmitted.value) {
        delete answers.value[question.key];
        dontKnow.value[question.key] = true;
    }
}

function isRight(question: Question): boolean {
    return (
        isCorrect(question, answers.value[question.key]) ||
        acceptedByGrader.value[question.key] === true
    );
}

/**
 * Ask the local model about typed answers that don't match the answer key exactly.
 * If it is unavailable, those answers stay wrong.
 */
async function gradeTypedAnswers(): Promise<void> {
    const toCheck = questions.value.filter(
        (question) =>
            question.kind === 'written' &&
            !isSkipped(question) &&
            !isCorrect(question, answers.value[question.key]),
    );

    if (toCheck.length === 0) {
        return;
    }

    try {
        const response = await fetch(props.deck.urls.grade, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-XSRF-TOKEN': xsrfToken(),
            },
            body: JSON.stringify({
                answers: toCheck.map((question) => ({
                    item: question.card.id,
                    side: question.side,
                    answer: answers.value[question.key],
                })),
            }),
        });
        const result: { graded: boolean; results?: boolean[] } = response.ok
            ? await response.json()
            : { graded: false };

        if (!result.graded || !result.results) {
            return;
        }

        toCheck.forEach((question, index) => {
            if (result.results![index]) {
                acceptedByGrader.value[question.key] = true;
            }
        });
    } catch {
        // Typed answers then have to match the answer key exactly.
    }
}

/**
 * Grade the test, save it with every answer, and open its review page.
 */
async function submitTest(): Promise<void> {
    if (!allAnswered.value) {
        return;
    }

    isSubmitted.value = true;
    isGrading.value = true;
    await gradeTypedAnswers();
    isGrading.value = false;

    router.post(
        props.deck.urls.attempts,
        {
            answers: questions.value.map((question) => ({
                item: question.card.id,
                kind: question.kind,
                correct: isRight(question),
                side: question.side,
                answer: answers.value[question.key]?.trim() || null,
                shown:
                    question.kind === 'true_false'
                        ? question.shownAnswer
                        : null,
                options:
                    question.kind === 'multiple_choice' ||
                    question.kind === 'matching'
                        ? question.options
                        : null,
                accepted: acceptedByGrader.value[question.key] === true,
                dont_know: dontKnow.value[question.key] === true,
            })),
        },
        {
            // A perfect score gets confetti, which keeps falling on the review page.
            onSuccess: () => {
                if (questions.value.every(isRight)) {
                    celebrate();
                }
            },
            onError: () => {
                isSubmitted.value = false;
            },
            onNetworkError: () => {
                isSubmitted.value = false;
            },
        },
    );
}

function choiceClass(question: Question, choice: string): string {
    return answers.value[question.key] === choice
        ? 'border-primary bg-primary/10 ring-2 ring-primary/40'
        : 'hover:border-primary/40 hover:bg-accent';
}

function optionLetter(index: number): string {
    return String.fromCharCode(65 + index);
}

function isSkipped(question: Question): boolean {
    return (answers.value[question.key] ?? '').trim() === '';
}
</script>

<template>
    <Head :title="`Test: ${deck.title}`" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
        <h1 class="flat-panel text-xl font-semibold tracking-tight">
            {{ deck.title }}
        </h1>

        <div
            v-if="!isStarted"
            class="flex flex-col gap-6 rounded-2xl border bg-card p-6 shadow-sm"
        >
            <div>
                <h2 class="text-lg font-semibold">Set up your test</h2>
                <p class="text-sm text-muted-foreground">
                    Choose the mix of questions. You can retake the test as many
                    times as you want.
                </p>
            </div>

            <div
                v-if="focus.length"
                class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-muted/50 p-3 text-sm"
            >
                <span class="flex items-center gap-2">
                    <ClipboardList class="size-4 text-primary" />
                    This test covers the {{ testCards.length }}
                    {{ testCards.length === 1 ? 'term' : 'terms' }}
                    {{ isRetake ? 'that you missed' : 'that you chose' }}.
                </span>
                <Link
                    :href="deck.urls.test"
                    class="font-medium text-primary underline-offset-4 hover:underline"
                >
                    Test all {{ cards.length }} terms instead
                </Link>
            </div>

            <div
                v-if="starredCount"
                class="flex flex-wrap items-center justify-between gap-3"
            >
                <Button
                    type="button"
                    :variant="
                        starredOnly && starredCount >= 2 ? 'default' : 'outline'
                    "
                    :disabled="starredCount < 2"
                    :aria-pressed="starredOnly"
                    @click="starredOnly = !starredOnly"
                >
                    <Star />
                    Only starred terms ({{ starredCount }})
                </Button>
                <span
                    v-if="starredCount < 2"
                    class="text-sm text-muted-foreground"
                >
                    Star at least two terms to test only those.
                </span>
            </div>

            <fieldset class="grid gap-2">
                <div class="mb-2 flex items-center justify-between gap-4">
                    <legend class="text-sm font-medium">Question mix</legend>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        @click="mix = { ...evenMix }"
                    >
                        Even mix
                    </Button>
                </div>
                <div class="grid gap-4">
                    <div
                        v-for="{ kind, label } in questionKinds"
                        :key="kind"
                        class="grid gap-2"
                    >
                        <div
                            class="flex items-baseline justify-between gap-4 text-sm"
                        >
                            <Label :for="`mix-${kind}`">{{ label }}</Label>
                            <span
                                class="text-muted-foreground tabular-nums"
                                :class="mix[kind] === 0 ? 'opacity-60' : ''"
                            >
                                <span class="font-medium text-foreground"
                                    >{{ mix[kind] }}%</span
                                >
                                · {{ countLabel(plannedCounts[kind]) }}
                            </span>
                        </div>
                        <input
                            :id="`mix-${kind}`"
                            type="range"
                            min="0"
                            max="100"
                            step="5"
                            class="w-full accent-primary"
                            :value="mix[kind]"
                            :aria-valuetext="`${mix[kind]}%, ${countLabel(plannedCounts[kind])}`"
                            @input="
                                setMix(
                                    kind,
                                    Number(
                                        ($event.target as HTMLInputElement)
                                            .value,
                                    ),
                                )
                            "
                        />
                    </div>
                </div>
                <p class="text-sm text-muted-foreground">
                    The sliders always add up to 100%. Moving one shares the
                    rest among the others. Set a slider to 0 to leave that type
                    out.
                </p>
            </fieldset>

            <fieldset class="grid gap-2">
                <legend class="mb-2 text-sm font-medium">Answer with</legend>
                <div class="flex flex-wrap gap-2">
                    <Button
                        v-for="{ mode, label } in answerModes"
                        :key="mode"
                        type="button"
                        :variant="answerSide === mode ? 'default' : 'outline'"
                        @click="answerSide = mode"
                    >
                        {{ label }}
                    </Button>
                </div>
                <p
                    v-if="answerSide === 'both'"
                    class="text-sm text-muted-foreground"
                >
                    About half the questions ask for the term, and half ask for
                    the definition.
                </p>
            </fieldset>

            <fieldset class="grid gap-2">
                <legend class="mb-2 text-sm font-medium">Questions</legend>
                <div class="flex flex-wrap gap-2">
                    <Button
                        v-for="count in questionLimitOptions"
                        :key="count"
                        type="button"
                        :variant="
                            questionLimit === count ? 'default' : 'outline'
                        "
                        @click="questionLimit = count"
                    >
                        {{
                            count === testCards.length ? `All ${count}` : count
                        }}
                    </Button>
                </div>
                <p class="text-sm text-muted-foreground">
                    <template v-if="questionLimit < testCards.length">
                        A shorter test picks more of the terms that you know
                        least, though any term can come up.
                    </template>
                    <template v-else>Every term gets one question.</template>
                    {{ levelSummary }}
                </p>
            </fieldset>

            <div>
                <Button
                    size="lg"
                    :disabled="allKinds.every((kind) => mix[kind] === 0)"
                    @click="startTest(testCards, questionLimit)"
                    >Start test</Button
                >
            </div>
        </div>

        <template v-else>
            <div
                v-if="focus.length"
                class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-muted/50 p-3 text-sm"
            >
                <span class="flex items-center gap-2">
                    <ClipboardList class="size-4 text-primary" />
                    This test covers the {{ testCards.length }}
                    {{ testCards.length === 1 ? 'term' : 'terms' }}
                    {{ isRetake ? 'that you missed' : 'that you chose' }}.
                </span>
                <Link
                    :href="deck.urls.test"
                    class="font-medium text-primary underline-offset-4 hover:underline"
                >
                    Test all {{ cards.length }} terms instead
                </Link>
            </div>
            <ol class="flex flex-col gap-4">
                <li
                    v-for="block in blocks"
                    :key="block.key"
                    class="flex flex-col gap-4 rounded-2xl border bg-card p-6 shadow-sm"
                >
                    <!-- Matching: several prompts share one list of answers. -->
                    <template v-if="block.kind === 'matching'">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <span
                                    class="text-xs tracking-wide text-muted-foreground uppercase"
                                >
                                    Matching
                                </span>
                                <p class="text-sm text-muted-foreground">
                                    Choose the matching
                                    {{
                                        answerLabel(
                                            block.questions[0].side,
                                        ).toLowerCase()
                                    }}
                                    for each
                                    {{
                                        promptLabel(
                                            block.questions[0].side,
                                        ).toLowerCase()
                                    }}.
                                </p>
                            </div>
                            <span
                                class="text-sm whitespace-nowrap text-muted-foreground"
                            >
                                {{ questionNumbers[block.questions[0].key] }}–{{
                                    questionNumbers[block.questions.at(-1)!.key]
                                }}
                                / {{ questions.length }}
                            </span>
                        </div>

                        <ol
                            class="grid gap-1 rounded-lg bg-muted/50 p-3 text-sm"
                        >
                            <li
                                v-for="(option, optionIndex) in block
                                    .questions[0].options"
                                :key="option"
                            >
                                <span class="font-semibold"
                                    >{{ optionLetter(optionIndex) }}.</span
                                >
                                {{ option }}
                            </li>
                        </ol>

                        <div
                            v-for="question in block.questions"
                            :key="question.key"
                            class="grid gap-2 rounded-lg border p-3 sm:grid-cols-[1fr_auto] sm:items-center"
                        >
                            <p class="font-medium">{{ question.prompt }}</p>
                            <select
                                class="h-9 rounded-md border border-input bg-background px-3 text-sm shadow-xs disabled:opacity-80"
                                :aria-label="`${answerLabel(question.side)} for ${question.prompt}`"
                                :value="
                                    dontKnow[question.key]
                                        ? DONT_KNOW
                                        : (answers[question.key] ?? '')
                                "
                                :disabled="isSubmitted"
                                @change="
                                    setAnswer(
                                        question,
                                        ($event.target as HTMLSelectElement)
                                            .value,
                                    )
                                "
                            >
                                <option value="">Choose…</option>
                                <option
                                    v-for="(
                                        option, optionIndex
                                    ) in question.options"
                                    :key="option"
                                    :value="option"
                                >
                                    {{ optionLetter(optionIndex) }}.
                                    {{
                                        option.length > 40
                                            ? `${option.slice(0, 40)}…`
                                            : option
                                    }}
                                </option>
                                <option :value="DONT_KNOW">I don't know</option>
                            </select>
                        </div>
                    </template>

                    <template v-else>
                        <div
                            v-for="question in block.questions"
                            :key="question.key"
                            class="flex flex-col gap-4"
                        >
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <span
                                        class="text-xs tracking-wide text-muted-foreground uppercase"
                                    >
                                        {{ promptLabel(question.side) }}
                                    </span>
                                    <p class="text-lg font-medium">
                                        {{ question.prompt }}
                                    </p>
                                </div>
                                <span
                                    class="text-sm whitespace-nowrap text-muted-foreground"
                                >
                                    {{ questionNumbers[question.key] }} /
                                    {{ questions.length }}
                                </span>
                            </div>

                            <!-- True/false: is the shown answer the right one? -->
                            <template v-if="question.kind === 'true_false'">
                                <div class="rounded-lg bg-muted/50 p-3">
                                    <span
                                        class="text-xs tracking-wide text-muted-foreground uppercase"
                                    >
                                        {{ answerLabel(question.side) }}
                                    </span>
                                    <p class="font-medium">
                                        {{ question.shownAnswer }}
                                    </p>
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <button
                                        v-for="choice in ['true', 'false']"
                                        :key="choice"
                                        type="button"
                                        class="flex items-center justify-between gap-2 rounded-lg border p-3 text-left text-sm transition"
                                        :class="choiceClass(question, choice)"
                                        :disabled="isSubmitted"
                                        @click="setAnswer(question, choice)"
                                    >
                                        <span>{{
                                            choice === 'true' ? 'True' : 'False'
                                        }}</span>
                                    </button>
                                </div>
                            </template>

                            <!-- Multiple choice -->
                            <div
                                v-else-if="question.kind === 'multiple_choice'"
                                class="grid gap-2 sm:grid-cols-2"
                            >
                                <button
                                    v-for="option in question.options"
                                    :key="option"
                                    type="button"
                                    class="flex items-center justify-between gap-2 rounded-lg border p-3 text-left text-sm transition"
                                    :class="choiceClass(question, option)"
                                    :disabled="isSubmitted"
                                    @click="setAnswer(question, option)"
                                >
                                    <span>{{ option }}</span>
                                </button>
                            </div>

                            <!-- Written -->
                            <template v-else>
                                <Input
                                    :model-value="answers[question.key] ?? ''"
                                    :disabled="isSubmitted"
                                    :aria-label="`Type the ${answerLabel(question.side).toLowerCase()}`"
                                    :placeholder="`Type the ${answerLabel(question.side).toLowerCase()}`"
                                    autocomplete="off"
                                    autocapitalize="off"
                                    spellcheck="false"
                                    @update:model-value="
                                        (value) =>
                                            setAnswer(question, String(value))
                                    "
                                />
                            </template>

                            <button
                                type="button"
                                class="flex items-center gap-1.5 self-start rounded-full border px-3 py-1.5 text-sm transition"
                                :class="
                                    dontKnow[question.key]
                                        ? 'border-primary bg-primary/10 ring-2 ring-primary/40'
                                        : 'text-muted-foreground hover:border-primary/40 hover:bg-accent hover:text-foreground'
                                "
                                :disabled="isSubmitted"
                                @click="chooseDontKnow(question)"
                            >
                                <CircleHelp class="size-4" />
                                I don't know
                            </button>
                        </div>
                    </template>
                </li>
            </ol>

            <div
                class="sticky bottom-0 flex items-center justify-between gap-4 border-t bg-background/95 py-4 backdrop-blur"
            >
                <span class="text-sm text-muted-foreground">
                    {{ answeredCount }} of {{ questions.length }} answered
                </span>
                <Button
                    size="lg"
                    :disabled="isSubmitted || !allAnswered"
                    @click="submitTest"
                >
                    <Spinner v-if="isSubmitted" />
                    {{
                        isGrading
                            ? 'Checking typed answers…'
                            : isSubmitted
                              ? 'Saving…'
                              : 'Submit test'
                    }}
                </Button>
            </div>
        </template>
    </div>
</template>
