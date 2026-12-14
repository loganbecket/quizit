<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { Check, GraduationCap, Star, X } from '@lucide/vue';
import { useEventListener } from '@vueuse/core';
import { computed, nextTick, ref, watch } from 'vue';
import KnowledgeBadge from '@/components/KnowledgeBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import AvatarReaction from '@/components/AvatarReaction.vue';
import { react } from '@/lib/avatarReaction';
import { deckCrumbs } from '@/lib/breadcrumbs';
import { celebrate } from '@/lib/confetti';
import { postJson } from '@/lib/http';
import { afterAnswer, learnOrder, learnQuestion, nextRound } from '@/lib/learn';
import type { LearnTerm } from '@/lib/learn';
import { recordStudyEvents } from '@/lib/studyEvents';
import { isCorrect } from '@/lib/testQuestions';
import type { AnswerMode, AnswerSide, Question } from '@/lib/testQuestions';
import type { DeckCard, DeckInfo, KnowledgeLevel } from '@/types';

const props = defineProps<{
    deck: DeckInfo;
    cards: DeckCard[];
    // Keys of the terms to study, such as the newest words. Empty means all of them.
    focus: string[];
}>();

// The terms to study: the chosen ones, or the whole deck.
const studyCards = computed(() =>
    props.focus.length
        ? props.cards.filter((card) => props.focus.includes(card.id))
        : props.cards,
);

setLayoutProps({
    breadcrumbs: deckCrumbs(props.deck, {
        title: 'Learn',
        href: props.deck.urls.learn,
    }),
});

const settingsKey = 'quizit.learn-settings';
const saved = (() => {
    try {
        return JSON.parse(localStorage.getItem(settingsKey) ?? '{}');
    } catch {
        return {};
    }
})();

const answerMode = ref<AnswerMode>(
    ['term', 'definition', 'both'].includes(saved.answerMode)
        ? saved.answerMode
        : 'term',
);
const starredOnly = ref(
    new URLSearchParams(window.location.search).get('starred') === '1',
);
const includeKnown = ref(false);

const answerModes: { mode: AnswerMode; label: string }[] = [
    { mode: 'term', label: 'Term' },
    { mode: 'definition', label: 'Definition' },
    { mode: 'both', label: 'Both' },
];

const starredCount = computed(
    () => studyCards.value.filter((card) => card.starred).length,
);
const sourceCards = computed(() =>
    starredOnly.value && starredCount.value > 0
        ? studyCards.value.filter((card) => card.starred)
        : studyCards.value,
);
const knownCount = computed(
    () =>
        sourceCards.value.filter((card) => card.knowledge.level === 'known')
            .length,
);
const plannedCount = computed(
    () => learnOrder(sourceCards.value, includeKnown.value, () => 0).length,
);

type Phase = 'setup' | 'question' | 'roundEnd' | 'finished';

const phase = ref<Phase>('setup');
const active = ref<LearnTerm[]>([]);
const waiting = ref<DeckCard[]>([]);
const sessionCards = ref<DeckCard[]>([]);
const round = ref(0);
const turn = ref(0);
const question = ref<Question | null>(null);
const typed = ref('');
const chosen = ref<string | null>(null);
const result = ref<'right' | 'wrong' | null>(null);
const isChecking = ref(false);
const roundRight = ref(0);
// How well each term in the session is known now, by card id, as answers come in.
const levels = ref<Record<string, KnowledgeLevel>>({});
// The terms that came up in this session, by card id.
const asked = ref<Record<string, boolean>>({});
const answerInput = ref<InstanceType<typeof Input> | null>(null);

const doneCount = computed(
    () =>
        sessionCards.value.length -
        waiting.value.length -
        active.value.filter((term) => term.stage !== 'done').length,
);
const currentTerm = computed(() => active.value[turn.value]);

// Learning every term in the session gets confetti. Stopping early does not.
watch(
    () => phase.value,
    (value) => {
        if (
            value === 'finished' &&
            sessionCards.value.length > 0 &&
            doneCount.value === sessionCards.value.length
        ) {
            celebrate();
        }
    },
);

const promptLabel = (side: AnswerSide) =>
    side === 'term' ? 'Definition' : 'Term';

function start(): void {
    localStorage.setItem(
        settingsKey,
        JSON.stringify({ answerMode: answerMode.value }),
    );
    sessionCards.value = learnOrder(sourceCards.value, includeKnown.value);
    levels.value = Object.fromEntries(
        sessionCards.value.map((card) => [card.id, card.knowledge.level]),
    );
    asked.value = {};
    active.value = [];
    waiting.value = [...sessionCards.value];
    round.value = 0;
    beginRound();
}

function beginRound(): void {
    const next = nextRound(active.value, waiting.value);
    active.value = next.active;
    waiting.value = next.waiting;

    if (active.value.length === 0) {
        phase.value = 'finished';

        return;
    }

    round.value++;
    roundRight.value = 0;
    turn.value = 0;
    ask();
}

function ask(): void {
    question.value = learnQuestion(
        currentTerm.value,
        props.cards,
        answerMode.value,
    );
    typed.value = '';
    chosen.value = null;
    result.value = null;
    phase.value = 'question';

    if (question.value.kind === 'written') {
        void nextTick(() => answerInput.value?.$el?.focus?.());
    }
}

/**
 * Ask the local model about a typed answer that doesn't match the answer key exactly.
 */
async function graderAccepts(q: Question, answer: string): Promise<boolean> {
    try {
        const response = await postJson<{
            graded: boolean;
            results?: boolean[];
        }>(props.deck.urls.grade, {
            answers: [{ item: q.card.id, side: q.side, answer }],
        });

        return response.graded && response.results?.[0] === true;
    } catch {
        return false;
    }
}

async function answer(given: string): Promise<void> {
    const q = question.value;

    if (!q || result.value !== null || isChecking.value) {
        return;
    }

    chosen.value = given;
    asked.value[q.card.id] = true;
    let correct = isCorrect(q, given);

    if (!correct && q.kind === 'written' && given.trim() !== '') {
        isChecking.value = true;
        correct = await graderAccepts(q, given);
        isChecking.value = false;
    }

    result.value = correct ? 'right' : 'wrong';
    react(correct ? 'right' : 'wrong');

    if (correct) {
        roundRight.value++;
    }

    active.value[turn.value] = afterAnswer(currentTerm.value, correct);

    void recordStudyEvents([
        { item: q.card.id, source: 'learn', kind: q.kind, correct },
    ]).then((knowledge) => {
        for (const [key, entry] of Object.entries(knowledge)) {
            levels.value[key] = entry.level;
        }
    });

    if (correct) {
        setTimeout(() => {
            if (result.value === 'right' && question.value === q) {
                advance();
            }
        }, 900);
    }
}

function advance(): void {
    if (turn.value + 1 < active.value.length) {
        turn.value++;
        ask();
    } else {
        phase.value = 'roundEnd';
    }
}

function choiceClass(option: string): string {
    if (result.value === null || !question.value) {
        return 'hover:border-primary/50 hover:bg-muted/50';
    }

    if (option === question.value.correctAnswer) {
        return 'border-green-600 bg-green-600/10';
    }

    return option === chosen.value
        ? 'border-red-500 bg-red-500/10'
        : 'opacity-60';
}

useEventListener(window, 'keydown', (event: KeyboardEvent) => {
    // A focused button or field handles its own Enter.
    if (
        event.target instanceof HTMLElement &&
        event.target.closest('button, input')
    ) {
        return;
    }

    if (phase.value === 'roundEnd' && event.key === 'Enter') {
        event.preventDefault();
        beginRound();

        return;
    }

    if (phase.value !== 'question' || !question.value) {
        return;
    }

    if (result.value !== null && event.key === 'Enter') {
        event.preventDefault();
        advance();

        return;
    }

    if (
        result.value === null &&
        question.value.kind === 'multiple_choice' &&
        ['1', '2', '3', '4'].includes(event.key)
    ) {
        const option = question.value.options[Number(event.key) - 1];

        if (option !== undefined) {
            void answer(option);
        }
    }
});
</script>

<template>
    <Head :title="`Learn: ${deck.title}`" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
        <div
            class="flat-panel flex flex-wrap items-center justify-between gap-3"
        >
            <div class="flex items-center gap-3">
                <AvatarReaction class="size-10" />
                <h1 class="text-xl font-semibold tracking-tight">
                    Learn: {{ deck.title }}
                </h1>
            </div>
            <span
                v-if="phase !== 'setup'"
                class="text-sm text-muted-foreground"
            >
                Round {{ round }} · {{ doneCount }} of
                {{ sessionCards.length }} learned
            </span>
        </div>

        <div
            v-if="phase !== 'setup'"
            class="h-1.5 overflow-hidden rounded-full bg-muted"
        >
            <div
                class="h-full bg-primary transition-all"
                :style="{
                    width: `${(doneCount / Math.max(1, sessionCards.length)) * 100}%`,
                }"
            />
        </div>

        <!-- Setup -->
        <div
            v-if="phase === 'setup'"
            class="grid gap-6 rounded-2xl border bg-card p-6 shadow-sm"
        >
            <div class="flex items-start gap-4">
                <GraduationCap class="mt-1 size-8 shrink-0 text-primary" />
                <div class="grid gap-1">
                    <p class="font-semibold">How learn mode works</p>
                    <p class="text-sm text-muted-foreground">
                        You work on a few terms at a time, starting with the
                        ones that you know least. Pick each answer from choices
                        first, then type it. A term is learned for this session
                        once you type it right. Every answer counts toward how
                        well you know the term.
                    </p>
                </div>
            </div>

            <fieldset class="grid gap-2">
                <legend class="mb-2 text-sm font-medium">Answer with</legend>
                <div class="flex flex-wrap gap-2">
                    <Button
                        v-for="{ mode, label } in answerModes"
                        :key="mode"
                        type="button"
                        :variant="answerMode === mode ? 'default' : 'outline'"
                        @click="answerMode = mode"
                    >
                        {{ label }}
                    </Button>
                </div>
            </fieldset>

            <div class="flex flex-wrap gap-2">
                <Button
                    v-if="starredCount"
                    type="button"
                    :variant="starredOnly ? 'default' : 'outline'"
                    :aria-pressed="starredOnly"
                    @click="starredOnly = !starredOnly"
                >
                    <Star />
                    Only starred terms ({{ starredCount }})
                </Button>
                <Button
                    v-if="knownCount && knownCount < sourceCards.length"
                    type="button"
                    :variant="includeKnown ? 'default' : 'outline'"
                    :aria-pressed="includeKnown"
                    @click="includeKnown = !includeKnown"
                >
                    <Check />
                    Include known terms ({{ knownCount }})
                </Button>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <Button size="lg" @click="start">Start learning</Button>
                <span class="text-sm text-muted-foreground">
                    {{ plannedCount }}
                    {{ plannedCount === 1 ? 'term' : 'terms' }} to
                    learn<template v-if="knownCount === sourceCards.length">
                        (you know all of them, so this is a review)</template
                    >.
                </span>
            </div>
        </div>

        <!-- Question -->
        <div
            v-else-if="phase === 'question' && question"
            class="grid gap-6 rounded-2xl border bg-card p-6 shadow-sm"
        >
            <div class="grid gap-2">
                <span
                    class="text-xs tracking-wide text-muted-foreground uppercase"
                >
                    {{ promptLabel(question.side) }}
                </span>
                <p class="text-2xl font-medium">{{ question.prompt }}</p>
            </div>

            <div
                v-if="question.kind === 'multiple_choice'"
                class="grid gap-2 sm:grid-cols-2"
            >
                <button
                    v-for="(option, index) in question.options"
                    :key="option"
                    type="button"
                    class="flex items-center gap-3 rounded-lg border p-3 text-left transition"
                    :class="choiceClass(option)"
                    :disabled="result !== null"
                    @click="answer(option)"
                >
                    <span
                        class="flex size-6 shrink-0 items-center justify-center rounded-full border text-xs text-muted-foreground"
                        >{{ index + 1 }}</span
                    >
                    {{ option }}
                </button>
            </div>

            <form
                v-else
                class="grid gap-2"
                @submit.prevent="result === null ? answer(typed) : advance()"
            >
                <span class="text-sm text-muted-foreground">
                    Type the {{ question.side }}.
                </span>
                <div class="flex gap-2">
                    <Input
                        ref="answerInput"
                        v-model="typed"
                        :disabled="result !== null || isChecking"
                        autocomplete="off"
                        autocapitalize="off"
                        spellcheck="false"
                        :aria-label="`Type the ${question.side}`"
                    />
                    <Button
                        v-if="result === null"
                        type="submit"
                        :disabled="isChecking"
                    >
                        <Spinner v-if="isChecking" />
                        Check
                    </Button>
                </div>
                <button
                    v-if="result === null && !isChecking"
                    type="button"
                    class="justify-self-start text-sm text-muted-foreground underline-offset-4 hover:underline"
                    @click="answer('')"
                >
                    I don't know
                </button>
            </form>

            <div
                v-if="result === 'right'"
                class="flex items-center gap-2 rounded-lg bg-green-600/10 p-3 font-medium text-green-700 dark:text-green-400"
            >
                <Check class="size-5" />
                Right!
            </div>
            <div
                v-else-if="result === 'wrong'"
                class="grid gap-3 rounded-lg bg-red-500/10 p-3"
            >
                <p
                    class="flex items-center gap-2 font-medium text-red-700 dark:text-red-400"
                >
                    <X class="size-5" />
                    Not quite. It comes back next round.
                </p>
                <p class="text-sm">
                    The answer:
                    <span class="font-semibold">{{
                        question.correctAnswer
                    }}</span>
                </p>
                <p
                    v-if="question.kind === 'written' && chosen"
                    class="text-sm text-muted-foreground"
                >
                    You typed: {{ chosen }}
                </p>
                <Button class="justify-self-start" @click="advance">
                    Continue
                </Button>
            </div>
        </div>

        <!-- Round end -->
        <div
            v-else-if="phase === 'roundEnd'"
            class="grid gap-4 rounded-2xl border bg-card p-6 text-center shadow-sm"
        >
            <p class="text-2xl font-semibold">Round {{ round }} done</p>
            <p class="text-muted-foreground">
                You got {{ roundRight }} of {{ active.length }} right. You have
                learned {{ doneCount }} of {{ sessionCards.length }} terms so
                far.
            </p>
            <div class="flex flex-wrap justify-center gap-2">
                <Button @click="beginRound">Next round</Button>
                <Button variant="outline" @click="phase = 'finished'">
                    Stop here
                </Button>
            </div>
            <p class="text-xs text-muted-foreground">Press Enter to go on.</p>
        </div>

        <!-- Finished -->
        <div
            v-else-if="phase === 'finished'"
            class="grid gap-6 rounded-2xl border bg-card p-6 shadow-sm"
        >
            <div class="grid gap-1 text-center">
                <p class="text-2xl font-semibold">
                    <template v-if="doneCount === sessionCards.length"
                        >You learned all
                        {{ sessionCards.length }} terms!</template
                    >
                    <template v-else
                        >You learned {{ doneCount }} of
                        {{ sessionCards.length }} terms.</template
                    >
                </p>
                <p class="text-sm text-muted-foreground">
                    Here is how well you know each term now, counting your tests
                    too.
                </p>
            </div>
            <ul class="grid gap-2">
                <li
                    v-for="card in sessionCards.filter(
                        (entry) => asked[entry.id],
                    )"
                    :key="card.id"
                    class="grid grid-cols-[1fr_2fr_auto] items-center gap-4 rounded-lg border p-3 text-sm"
                >
                    <span class="font-medium">{{ card.term }}</span>
                    <span class="text-muted-foreground">{{
                        card.definition
                    }}</span>
                    <KnowledgeBadge :level="levels[card.id]" />
                </li>
            </ul>
            <div class="flex flex-wrap justify-center gap-2">
                <Button @click="phase = 'setup'">Learn again</Button>
                <Button variant="outline" as-child>
                    <Link :href="deck.urls.test">Take a practice test</Link>
                </Button>
            </div>
        </div>
    </div>
</template>
