<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import {
    ChartLine,
    CircleCheck,
    CircleX,
    RotateCcw,
    Sparkles,
    Star,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import AvatarReaction from '@/components/AvatarReaction.vue';
import { Button } from '@/components/ui/button';
import type { AvatarMood } from '@/lib/avatar';
import { deckCrumbs } from '@/lib/breadcrumbs';
import { formatTakenAt, scorePercent } from '@/lib/study';
import { questionKinds } from '@/lib/testQuestions';
import { show } from '@/routes/test-attempts';
import type {
    DeckInfo,
    QuestionKindName,
    ReviewQuestion,
    TestAttempt,
} from '@/types';

/**
 * A finished test, question by question. It opens on the questions that were missed.
 */
const props = defineProps<{
    deck: DeckInfo;
    attempt: TestAttempt;
    questions: ReviewQuestion[];
    detailed: boolean;
}>();

setLayoutProps({
    breadcrumbs: deckCrumbs(
        props.deck,
        ...(props.deck.urls.results === props.deck.urls.home
            ? []
            : [{ title: 'Results', href: props.deck.urls.results }]),
        { title: 'Test review', href: show(props.attempt.id) },
    ),
});

const kindLabels = Object.fromEntries(
    questionKinds.map(({ kind, label }) => [kind, label]),
) as Record<QuestionKindName, string>;

// The avatar cheers a test score: heart eyes for a perfect score and a wink for a low one.
const scoreMood = computed<AvatarMood>(() => {
    const { correct_count, question_count } = props.attempt;

    if (correct_count === question_count) {
        return 'right';
    }

    return scorePercent(props.attempt) >= 70 ? 'cheer' : 'wink';
});

const missed = computed(() =>
    props.questions.filter((question) => !question.correct),
);

const view = ref<'missed' | 'all'>(missed.value.length ? 'missed' : 'all');

const shown = computed(() =>
    view.value === 'missed' ? missed.value : props.questions,
);

// The missed terms that are still in the deck, for a test on just those.
const retestUrl = computed(() => {
    const items = [
        ...new Set(
            missed.value
                .map((question) => question.item)
                .filter((item): item is string => item !== null),
        ),
    ];

    return items.length
        ? {
              url: `${props.deck.urls.test}?items=${items.join(',')}&reason=missed`,
              count: items.length,
          }
        : null;
});

const promptLabel = (question: ReviewQuestion) =>
    question.side === 'term' ? 'Definition' : 'Term';

const answerLabel = (question: ReviewQuestion) =>
    question.side === 'term' ? 'term' : 'definition';

function trueFalse(value: string | null): string | null {
    if (value === 'true') {
        return 'True';
    }

    return value === 'false' ? 'False' : value;
}

// A true/false question is true when it showed the right answer.
function trueFalseKey(question: ReviewQuestion): string {
    return question.shown_answer === question.correct_answer ? 'True' : 'False';
}
</script>

<template>
    <Head :title="`Test review: ${deck.title}`" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col gap-4 rounded-2xl border bg-card p-6 shadow-sm"
        >
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="text-xl font-semibold tracking-tight">
                        {{ deck.title }}
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        Taken {{ formatTakenAt(attempt) }}
                    </p>
                </div>
                <div class="flex items-center gap-4 text-right">
                    <AvatarReaction :mood="scoreMood" class="size-16" />
                    <div>
                        <p class="text-4xl font-semibold tabular-nums">
                            {{ scorePercent(attempt) }}%
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{ attempt.correct_count }} of
                            {{ attempt.question_count }} correct
                        </p>
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button v-if="retestUrl" as-child>
                    <Link :href="retestUrl.url">
                        <RotateCcw />
                        Retest the {{ retestUrl.count }} I missed
                    </Link>
                </Button>
                <Button :variant="retestUrl ? 'outline' : 'default'" as-child>
                    <Link :href="deck.urls.test">
                        <RotateCcw v-if="!retestUrl" />
                        Retake test
                    </Link>
                </Button>
                <Button variant="ghost" as-child>
                    <Link :href="deck.urls.results">
                        <ChartLine />
                        All results
                    </Link>
                </Button>
            </div>
        </div>

        <p
            v-if="!detailed"
            class="rounded-xl border border-dashed bg-background p-4 text-sm text-muted-foreground"
        >
            This test was taken before answers were saved, so it shows only
            which terms you got right and wrong.
        </p>

        <div class="flex gap-1 self-start rounded-lg bg-muted p-1">
            <button
                v-for="option in [
                    { value: 'missed', label: `Missed (${missed.length})` },
                    {
                        value: 'all',
                        label: `All questions (${questions.length})`,
                    },
                ] as const"
                :key="option.value"
                type="button"
                class="rounded-md px-3.5 py-1.5 text-sm transition-colors"
                :class="
                    view === option.value
                        ? 'bg-background text-foreground shadow-xs'
                        : 'text-muted-foreground hover:text-foreground'
                "
                :aria-pressed="view === option.value"
                @click="view = option.value"
            >
                {{ option.label }}
            </button>
        </div>

        <p
            v-if="shown.length === 0"
            class="rounded-xl border bg-card p-8 text-center text-muted-foreground"
        >
            You didn't miss anything. Nice work!
        </p>

        <ol class="flex flex-col gap-3">
            <li
                v-for="question in shown"
                :key="question.id"
                class="flex flex-col gap-3 rounded-xl border border-l-4 bg-card p-5"
                :class="
                    question.correct ? 'border-l-green-600' : 'border-l-red-600'
                "
            >
                <div
                    class="flex items-center justify-between gap-4 text-sm text-muted-foreground"
                >
                    <span>
                        {{ question.number }}.
                        {{ kindLabels[question.kind] }}
                    </span>
                    <span
                        class="flex items-center gap-1.5 font-medium"
                        :class="
                            question.correct
                                ? 'text-green-700 dark:text-green-500'
                                : 'text-red-700 dark:text-red-500'
                        "
                    >
                        <component
                            :is="question.correct ? CircleCheck : CircleX"
                            class="size-4"
                        />
                        {{ question.correct ? 'Correct' : 'Missed' }}
                    </span>
                </div>

                <template v-if="question.side">
                    <div>
                        <span
                            class="text-xs tracking-wide text-muted-foreground uppercase"
                        >
                            {{ promptLabel(question) }}
                        </span>
                        <p class="text-lg font-medium">
                            {{ question.prompt }}
                        </p>
                    </div>

                    <dl class="grid gap-1.5 text-sm">
                        <div
                            v-if="question.kind === 'true_false'"
                            class="flex flex-wrap gap-x-2"
                        >
                            <dt class="text-muted-foreground">
                                The {{ answerLabel(question) }} shown:
                            </dt>
                            <dd class="font-medium">
                                {{ question.shown_answer }}
                            </dd>
                        </div>
                        <div class="flex flex-wrap gap-x-2">
                            <dt class="text-muted-foreground">Your answer:</dt>
                            <dd
                                v-if="question.given_answer"
                                class="font-medium"
                                :class="
                                    question.correct
                                        ? ''
                                        : 'text-red-700 line-through decoration-red-700/50 dark:text-red-500'
                                "
                            >
                                {{
                                    question.kind === 'true_false'
                                        ? trueFalse(question.given_answer)
                                        : question.given_answer
                                }}
                            </dd>
                            <dd
                                v-else-if="question.dont_know"
                                class="flex items-center gap-1.5 text-red-700 dark:text-red-500"
                            >
                                I don't know
                                <span
                                    class="flex items-center gap-1 text-muted-foreground"
                                >
                                    ·
                                    <Star
                                        class="size-3.5 fill-amber-400 text-amber-500"
                                    />
                                    Starred
                                </span>
                            </dd>
                            <dd v-else class="text-red-700 dark:text-red-500">
                                Skipped
                            </dd>
                        </div>
                        <div
                            v-if="
                                !question.correct || question.accepted_by_grader
                            "
                            class="flex flex-wrap gap-x-2"
                        >
                            <dt class="text-muted-foreground">
                                {{
                                    question.accepted_by_grader
                                        ? 'The answer key says:'
                                        : 'Correct answer:'
                                }}
                            </dt>
                            <dd
                                class="font-medium text-green-700 dark:text-green-500"
                            >
                                <template v-if="question.kind === 'true_false'">
                                    {{ trueFalseKey(question) }}
                                    <span
                                        v-if="
                                            trueFalseKey(question) === 'False'
                                        "
                                        class="font-normal text-foreground"
                                    >
                                        · the {{ answerLabel(question) }} is
                                        <span class="font-medium">{{
                                            question.correct_answer
                                        }}</span>
                                    </span>
                                </template>
                                <template v-else>
                                    {{ question.correct_answer }}
                                </template>
                            </dd>
                        </div>
                        <p
                            v-if="question.accepted_by_grader"
                            class="flex items-center gap-1.5 text-muted-foreground"
                        >
                            <Sparkles class="size-4 shrink-0 text-green-600" />
                            Accepted as close enough.
                        </p>
                    </dl>
                </template>

                <dl
                    v-else
                    class="grid gap-1 text-sm sm:grid-cols-[auto_1fr] sm:gap-x-3"
                >
                    <dt class="text-muted-foreground">Term</dt>
                    <dd class="font-medium">{{ question.term }}</dd>
                    <dt class="text-muted-foreground">Definition</dt>
                    <dd class="font-medium">{{ question.definition }}</dd>
                </dl>
            </li>
        </ol>
    </div>
</template>
