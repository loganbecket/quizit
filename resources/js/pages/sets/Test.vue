<script setup lang="ts">
import { Head, Link, router, setLayoutProps } from '@inertiajs/vue3';
import { Check, RotateCcw, X } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { shuffle } from '@/lib/study';
import {
    buildQuestions,
    groupQuestions,
    isCorrect,
    questionKinds,
} from '@/lib/testQuestions';
import type { AnswerSide, Question, QuestionKind } from '@/lib/testQuestions';
import { dashboard } from '@/routes';
import { show, test } from '@/routes/sets';
import { store as storeTestAttempt } from '@/routes/sets/test-attempts';
import type { StudyCard, StudySet } from '@/types';

const props = defineProps<{
    studySet: StudySet;
    cards: StudyCard[];
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'My sets', href: dashboard() },
        { title: props.studySet.title, href: show(props.studySet.id) },
        { title: 'Practice test', href: test(props.studySet.id) },
    ],
});

const settingsKey = 'quizit.test-settings';
const allKinds = questionKinds.map(({ kind }) => kind);

function loadSettings(): { answerSide: AnswerSide; kinds: QuestionKind[] } {
    try {
        const saved = JSON.parse(localStorage.getItem(settingsKey) ?? '{}');
        const kinds = Array.isArray(saved.kinds)
            ? allKinds.filter((kind) => saved.kinds.includes(kind))
            : [];

        return {
            answerSide:
                saved.answerSide === 'definition' ? 'definition' : 'term',
            kinds: kinds.length ? kinds : allKinds,
        };
    } catch {
        return { answerSide: 'term', kinds: allKinds };
    }
}

const savedSettings = loadSettings();
const answerSide = ref<AnswerSide>(savedSettings.answerSide);
const enabledKinds = ref<QuestionKind[]>(savedSettings.kinds);
const questionLimit = ref<number>(props.cards.length);
const questions = ref<Question[]>([]);
const answers = ref<Record<string, string>>({});
const isSubmitted = ref(false);
const isStarted = ref(false);

watch([answerSide, enabledKinds], () => {
    localStorage.setItem(
        settingsKey,
        JSON.stringify({
            answerSide: answerSide.value,
            kinds: enabledKinds.value,
        }),
    );
});

const questionLimitOptions = computed(() => {
    const options = [10, 20, 30].filter((count) => count < props.cards.length);

    return [...options, props.cards.length];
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
            (question) => (answers.value[question.key] ?? '').trim() !== '',
        ).length,
);

const correctCount = computed(
    () =>
        questions.value.filter((question) =>
            isCorrect(question, answers.value[question.key]),
        ).length,
);

const missedCards = computed(() =>
    questions.value
        .filter((question) => !isCorrect(question, answers.value[question.key]))
        .map((question) => question.card),
);

const scorePercent = computed(() =>
    Math.round((correctCount.value / questions.value.length) * 100),
);

const promptLabel = computed(() =>
    answerSide.value === 'term' ? 'Definition' : 'Term',
);

const answerLabel = computed(() =>
    answerSide.value === 'term' ? 'Term' : 'Definition',
);

function toggleKind(kind: QuestionKind, enabled: boolean): void {
    enabledKinds.value = enabled
        ? allKinds.filter(
              (candidate) =>
                  candidate === kind || enabledKinds.value.includes(candidate),
          )
        : enabledKinds.value.filter((candidate) => candidate !== kind);
}

function startTest(cards: StudyCard[], limit: number): void {
    questions.value = buildQuestions(
        shuffle(cards).slice(0, limit),
        props.cards,
        {
            answerSide: answerSide.value,
            kinds: enabledKinds.value,
        },
    );
    answers.value = {};
    isSubmitted.value = false;
    isStarted.value = true;
    window.scrollTo({ top: 0 });
}

function setAnswer(question: Question, answer: string): void {
    if (!isSubmitted.value) {
        answers.value[question.key] = answer;
    }
}

function submitTest(): void {
    isSubmitted.value = true;
    window.scrollTo({ top: 0, behavior: 'smooth' });

    router.post(
        storeTestAttempt(props.studySet.id).url,
        {
            question_count: questions.value.length,
            correct_count: correctCount.value,
        },
        { preserveState: true, preserveScroll: true },
    );
}

function retakeMissed(): void {
    startTest(missedCards.value, missedCards.value.length);
}

function retakeAll(): void {
    startTest(props.cards, questionLimit.value);
}

function choiceClass(question: Question, choice: string): string {
    const isSelected = answers.value[question.key] === choice;
    const isRightChoice =
        question.kind === 'true_false'
            ? choice === String(question.shownAnswer === question.correctAnswer)
            : choice === question.correctAnswer;

    if (!isSubmitted.value) {
        return isSelected
            ? 'border-primary bg-primary/10 ring-2 ring-primary/40'
            : 'hover:border-primary/40 hover:bg-accent';
    }

    if (isRightChoice) {
        return 'border-green-600 bg-green-50 dark:bg-green-950/40';
    }

    if (isSelected) {
        return 'border-red-600 bg-red-50 dark:bg-red-950/40';
    }

    return 'opacity-60';
}

function resultClass(question: Question): string {
    if (!isSubmitted.value) {
        return '';
    }

    return isCorrect(question, answers.value[question.key])
        ? 'border-green-600 bg-green-50 dark:bg-green-950/40'
        : 'border-red-600 bg-red-50 dark:bg-red-950/40';
}

function optionLetter(index: number): string {
    return String.fromCharCode(65 + index);
}

function isSkipped(question: Question): boolean {
    return (answers.value[question.key] ?? '').trim() === '';
}
</script>

<template>
    <Head :title="`Practice test: ${studySet.title}`" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
        <h1 class="text-xl font-semibold tracking-tight">
            {{ studySet.title }}
        </h1>

        <div
            v-if="!isStarted"
            class="flex flex-col gap-6 rounded-2xl border bg-card p-6 shadow-sm"
        >
            <div>
                <h2 class="text-lg font-semibold">Set up your test</h2>
                <p class="text-sm text-muted-foreground">
                    Choose the kinds of questions. You can retake the test as
                    many times as you want.
                </p>
            </div>

            <fieldset class="grid gap-2">
                <legend class="mb-2 text-sm font-medium">Question types</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    <Label
                        v-for="{ kind, label } in questionKinds"
                        :key="kind"
                        :for="`kind-${kind}`"
                        class="flex items-center gap-3 rounded-lg border p-3 font-normal"
                    >
                        <Checkbox
                            :id="`kind-${kind}`"
                            :model-value="enabledKinds.includes(kind)"
                            @update:model-value="
                                (value) => toggleKind(kind, value === true)
                            "
                        />
                        <span>{{ label }}</span>
                    </Label>
                </div>
                <p
                    v-if="enabledKinds.length === 0"
                    class="text-sm text-red-600"
                >
                    Choose at least one question type.
                </p>
            </fieldset>

            <fieldset class="grid gap-2">
                <legend class="mb-2 text-sm font-medium">Answer with</legend>
                <div class="flex flex-wrap gap-2">
                    <Button
                        type="button"
                        :variant="answerSide === 'term' ? 'default' : 'outline'"
                        @click="answerSide = 'term'"
                    >
                        Term
                    </Button>
                    <Button
                        type="button"
                        :variant="
                            answerSide === 'definition' ? 'default' : 'outline'
                        "
                        @click="answerSide = 'definition'"
                    >
                        Definition
                    </Button>
                </div>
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
                        {{ count === cards.length ? `All ${count}` : count }}
                    </Button>
                </div>
            </fieldset>

            <div>
                <Button
                    size="lg"
                    :disabled="enabledKinds.length === 0"
                    @click="startTest(cards, questionLimit)"
                    >Start test</Button
                >
            </div>
        </div>

        <template v-else>
            <div
                v-if="isSubmitted"
                class="flex flex-col gap-4 rounded-2xl border bg-card p-6 shadow-sm"
            >
                <div>
                    <p class="text-sm text-muted-foreground">Your score</p>
                    <p class="text-4xl font-semibold">{{ scorePercent }}%</p>
                    <p class="text-muted-foreground">
                        {{ correctCount }} of {{ questions.length }} correct
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button @click="retakeAll">
                        <RotateCcw />
                        Retake test
                    </Button>
                    <Button
                        v-if="missedCards.length"
                        variant="outline"
                        @click="retakeMissed"
                    >
                        Retest the {{ missedCards.length }} I missed
                    </Button>
                    <Button variant="ghost" @click="isStarted = false">
                        Change settings
                    </Button>
                    <Button variant="ghost" as-child>
                        <Link :href="show(studySet.id)">Back to set</Link>
                    </Button>
                </div>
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
                                    {{ answerLabel.toLowerCase() }} for each
                                    {{ promptLabel.toLowerCase() }}.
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
                            :class="resultClass(question)"
                        >
                            <p class="font-medium">{{ question.prompt }}</p>
                            <select
                                class="h-9 rounded-md border border-input bg-background px-3 text-sm shadow-xs disabled:opacity-80"
                                :aria-label="`${answerLabel} for ${question.prompt}`"
                                :value="answers[question.key] ?? ''"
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
                            </select>
                            <p
                                v-if="
                                    isSubmitted &&
                                    !isCorrect(question, answers[question.key])
                                "
                                class="text-sm sm:col-span-2"
                            >
                                Correct answer:
                                <span class="font-medium">{{
                                    question.correctAnswer
                                }}</span>
                            </p>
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
                                        {{ promptLabel }}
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
                                        {{ answerLabel }}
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
                                <p
                                    v-if="
                                        isSubmitted &&
                                        question.shownAnswer !==
                                            question.correctAnswer
                                    "
                                    class="text-sm"
                                >
                                    Correct answer:
                                    <span class="font-medium">{{
                                        question.correctAnswer
                                    }}</span>
                                </p>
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
                                    <Check
                                        v-if="
                                            isSubmitted &&
                                            option === question.correctAnswer
                                        "
                                        class="size-4 shrink-0 text-green-600"
                                    />
                                    <X
                                        v-else-if="
                                            isSubmitted &&
                                            answers[question.key] === option
                                        "
                                        class="size-4 shrink-0 text-red-600"
                                    />
                                </button>
                            </div>

                            <!-- Written -->
                            <template v-else>
                                <Input
                                    :model-value="answers[question.key] ?? ''"
                                    :class="resultClass(question)"
                                    :disabled="isSubmitted"
                                    :aria-label="`Type the ${answerLabel.toLowerCase()}`"
                                    :placeholder="`Type the ${answerLabel.toLowerCase()}`"
                                    autocomplete="off"
                                    autocapitalize="off"
                                    spellcheck="false"
                                    @update:model-value="
                                        (value) =>
                                            setAnswer(question, String(value))
                                    "
                                />
                                <p
                                    v-if="
                                        isSubmitted &&
                                        !isCorrect(
                                            question,
                                            answers[question.key],
                                        )
                                    "
                                    class="text-sm"
                                >
                                    Correct answer:
                                    <span class="font-medium">{{
                                        question.correctAnswer
                                    }}</span>
                                </p>
                            </template>

                            <p
                                v-if="isSubmitted && isSkipped(question)"
                                class="text-sm text-red-600"
                            >
                                You skipped this question.
                            </p>
                        </div>
                    </template>
                </li>
            </ol>

            <div
                v-if="!isSubmitted"
                class="sticky bottom-0 flex items-center justify-between gap-4 border-t bg-background/95 py-4 backdrop-blur"
            >
                <span class="text-sm text-muted-foreground">
                    {{ answeredCount }} of {{ questions.length }} answered
                </span>
                <Button size="lg" @click="submitTest">Submit test</Button>
            </div>
        </template>
    </div>
</template>
