<script setup lang="ts">
import { Head, Link, router, setLayoutProps } from '@inertiajs/vue3';
import { Check, RotateCcw, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { shuffle } from '@/lib/study';
import { dashboard } from '@/routes';
import { show, test } from '@/routes/sets';
import { store as storeTestAttempt } from '@/routes/sets/test-attempts';
import type { StudyCard, StudySet } from '@/types';

type AnswerSide = 'term' | 'definition';

type Question = {
    card: StudyCard;
    prompt: string;
    correctAnswer: string;
    options: string[];
};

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

const answerSide = ref<AnswerSide>('term');
const questionLimit = ref<number>(props.cards.length);
const questions = ref<Question[]>([]);
const selectedAnswers = ref<Record<number, string>>({});
const isSubmitted = ref(false);
const isStarted = ref(false);

const questionLimitOptions = computed(() => {
    const options = [10, 20, 30].filter((count) => count < props.cards.length);

    return [...options, props.cards.length];
});

const answeredCount = computed(() => Object.keys(selectedAnswers.value).length);

const correctCount = computed(
    () =>
        questions.value.filter(
            (question, index) =>
                selectedAnswers.value[index] === question.correctAnswer,
        ).length,
);

const missedCards = computed(() =>
    questions.value
        .filter(
            (question, index) =>
                selectedAnswers.value[index] !== question.correctAnswer,
        )
        .map((question) => question.card),
);

const scorePercent = computed(() =>
    Math.round((correctCount.value / questions.value.length) * 100),
);

function answerFor(card: StudyCard): string {
    return answerSide.value === 'term' ? card.term : card.definition;
}

function promptFor(card: StudyCard): string {
    return answerSide.value === 'term' ? card.definition : card.term;
}

function buildQuestion(card: StudyCard): Question {
    const correctAnswer = answerFor(card);
    const distractors = shuffle([
        ...new Set(
            props.cards
                .map((otherCard) => answerFor(otherCard))
                .filter((answer) => answer !== correctAnswer),
        ),
    ]).slice(0, 3);

    return {
        card,
        prompt: promptFor(card),
        correctAnswer,
        options: shuffle([correctAnswer, ...distractors]),
    };
}

function startTest(cards: StudyCard[], limit: number): void {
    questions.value = shuffle(cards)
        .slice(0, limit)
        .map((card) => buildQuestion(card));
    selectedAnswers.value = {};
    isSubmitted.value = false;
    isStarted.value = true;
    window.scrollTo({ top: 0 });
}

function selectAnswer(questionIndex: number, option: string): void {
    if (!isSubmitted.value) {
        selectedAnswers.value[questionIndex] = option;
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

function optionClass(questionIndex: number, option: string): string {
    const isSelected = selectedAnswers.value[questionIndex] === option;
    const isCorrect = questions.value[questionIndex].correctAnswer === option;

    if (!isSubmitted.value) {
        return isSelected
            ? 'border-primary bg-primary/10 ring-2 ring-primary/40'
            : 'hover:border-primary/40 hover:bg-accent';
    }

    if (isCorrect) {
        return 'border-green-600 bg-green-50 dark:bg-green-950/40';
    }

    if (isSelected) {
        return 'border-red-600 bg-red-50 dark:bg-red-950/40';
    }

    return 'opacity-60';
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
                    Every question is multiple choice. You can retake the test
                    as many times as you want.
                </p>
            </div>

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
                <Button size="lg" @click="startTest(cards, questionLimit)"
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
                    v-for="(question, questionIndex) in questions"
                    :key="`${question.card.id}-${questionIndex}`"
                    class="flex flex-col gap-4 rounded-2xl border bg-card p-6 shadow-sm"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <span
                                class="text-xs tracking-wide text-muted-foreground uppercase"
                            >
                                {{
                                    answerSide === 'term'
                                        ? 'Definition'
                                        : 'Term'
                                }}
                            </span>
                            <p class="text-lg font-medium">
                                {{ question.prompt }}
                            </p>
                        </div>
                        <span class="text-sm text-muted-foreground">
                            {{ questionIndex + 1 }} / {{ questions.length }}
                        </span>
                    </div>

                    <div class="grid gap-2 sm:grid-cols-2">
                        <button
                            v-for="option in question.options"
                            :key="option"
                            type="button"
                            class="flex items-center justify-between gap-2 rounded-lg border p-3 text-left text-sm transition"
                            :class="optionClass(questionIndex, option)"
                            :disabled="isSubmitted"
                            @click="selectAnswer(questionIndex, option)"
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
                                    selectedAnswers[questionIndex] === option
                                "
                                class="size-4 shrink-0 text-red-600"
                            />
                        </button>
                    </div>

                    <p
                        v-if="
                            isSubmitted &&
                            selectedAnswers[questionIndex] === undefined
                        "
                        class="text-sm text-red-600"
                    >
                        You skipped this question.
                    </p>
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
