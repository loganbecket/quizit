<script setup lang="ts">
import { Head, setLayoutProps } from '@inertiajs/vue3';
import { CloudRain } from '@lucide/vue';
import { useEventListener, useRafFn } from '@vueuse/core';
import { computed, ref } from 'vue';
import GameHeader from '@/components/games/GameHeader.vue';
import GameOver from '@/components/games/GameOver.vue';
import GameStart from '@/components/games/GameStart.vue';
import { useArcadeGame } from '@/composables/useArcadeGame';
import type { ArcadeGameProps } from '@/composables/useArcadeGame';
import { deckCrumbs } from '@/lib/breadcrumbs';
import {
    buildChoices,
    fallMilliseconds,
    nextCard,
    quickPoints,
} from '@/lib/games';
import type { DeckCard, DeckInfo } from '@/types';

const props = defineProps<ArcadeGameProps & { deck: DeckInfo }>();

const gamesHref = computed(
    () =>
        props.deck.urls.games +
        (props.focus.length ? `?items=${props.focus.join(',')}` : ''),
);

setLayoutProps({
    breadcrumbs: deckCrumbs(
        props.deck,
        { title: 'Games', href: gamesHref.value },
        { title: props.game.title, href: props.game.href },
    ),
});

const arcade = useArcadeGame(props);
const { phase, score, lives, best, correct, missed, previousBest, isNewBest } =
    arcade;

const current = ref<DeckCard | null>(null);
const choices = ref<string[]>([]);
// How far the term has fallen, from 0 at the top to 1 on the ground.
const fallen = ref(0);
// Set while the answer shows, before the next term falls. `chosen` is null when the
// term hit the ground.
const feedback = ref<{ chosen: string | null; right: boolean } | null>(null);
// Each term gets a new number, so that a delayed step for an old term does nothing.
const turn = ref(0);

const { pause, resume } = useRafFn(
    ({ delta }) => {
        if (
            phase.value !== 'playing' ||
            current.value === null ||
            feedback.value !== null
        ) {
            return;
        }

        // A long frame, such as after switching tabs, moves the term only a little.
        fallen.value += Math.min(delta, 50) / fallMilliseconds(correct.value);

        if (fallen.value >= 1) {
            fallen.value = 1;
            miss(null);
        }
    },
    { immediate: false },
);

function start(): void {
    arcade.start();
    current.value = null;
    next();
    resume();
}

function next(): void {
    const card = nextCard(
        arcade.pool.value,
        current.value ? [current.value.id] : [],
    );
    turn.value++;
    current.value = card;
    choices.value = buildChoices(card, arcade.deck.value, 'definition');
    fallen.value = 0;
    feedback.value = null;
}

function after(milliseconds: number): void {
    const thisTurn = turn.value;
    setTimeout(() => {
        if (thisTurn === turn.value && phase.value === 'playing') {
            next();
        }
    }, milliseconds);
}

function miss(chosen: string | null): void {
    feedback.value = { chosen, right: false };

    if (arcade.scoreMiss(current.value!)) {
        after(1500);
    } else {
        pause();
    }
}

function choose(choice: string): void {
    if (
        phase.value !== 'playing' ||
        current.value === null ||
        feedback.value !== null
    ) {
        return;
    }

    if (choice === current.value.definition) {
        feedback.value = { chosen: choice, right: true };
        arcade.scoreRight(quickPoints(fallen.value));
        after(350);
    } else {
        miss(choice);
    }
}

useEventListener(window, 'keydown', (event: KeyboardEvent) => {
    const index = ['1', '2', '3', '4'].indexOf(event.key);

    if (index >= 0 && choices.value[index] !== undefined) {
        event.preventDefault();
        choose(choices.value[index]);
    }
});

function blockClass(): string {
    if (feedback.value?.right) {
        return 'scale-125 border-green-500 opacity-0';
    }

    if (feedback.value) {
        return 'border-red-500 bg-red-50 dark:bg-red-950 animate-[shake_0.3s]';
    }

    return 'border-primary/40';
}

function choiceClass(choice: string): string {
    if (feedback.value === null) {
        return 'hover:border-primary/50 hover:bg-muted/50';
    }

    if (choice === current.value?.definition) {
        return 'border-green-500 bg-green-500/10';
    }

    return choice === feedback.value.chosen
        ? 'border-red-500 bg-red-500/10'
        : 'opacity-50';
}
</script>

<template>
    <Head :title="`${props.game.title}: ${deck.title}`" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-4 p-4 md:p-6">
        <GameHeader
            :title="`${props.game.title}: ${deck.title}`"
            :score="score"
            :best="best"
            :lives="lives"
            :playing="phase === 'playing'"
        />

        <GameStart
            v-if="phase === 'ready'"
            :icon="CloudRain"
            :title="props.game.title"
            @start="start"
        >
            <p>
                A term falls from the top. Pick its definition before it hits
                the ground. The sooner you pick, the more points you get.
            </p>
            <p>
                A wrong pick or a term that lands costs one of your three lives.
                The terms fall faster as you go.
            </p>
            <p class="text-sm">On a keyboard, press 1 to 4 to pick.</p>
        </GameStart>

        <template v-else-if="phase === 'playing'">
            <div
                class="relative h-[34vh] min-h-48 overflow-hidden rounded-2xl border bg-gradient-to-b from-sky-500/10 via-card to-card"
            >
                <div
                    v-if="current"
                    :key="current.id + turn"
                    class="absolute left-1/2 max-w-[85%] rounded-xl border-2 bg-card px-5 py-3 text-center text-lg font-semibold shadow-md transition-[opacity,scale,border-color] duration-300"
                    :class="blockClass()"
                    :style="{
                        top: `${fallen * 100}%`,
                        transform: `translate(-50%, -${fallen * 100}%)`,
                    }"
                >
                    {{ current.term }}
                </div>
                <div
                    class="absolute inset-x-0 bottom-0 h-1.5 bg-gradient-to-r from-red-500/60 via-orange-400/60 to-red-500/60"
                />
            </div>

            <div class="grid gap-2 sm:grid-cols-2">
                <button
                    v-for="(choice, index) in choices"
                    :key="choice"
                    type="button"
                    class="flex items-start gap-3 rounded-xl border bg-card p-3 text-left text-sm shadow-xs transition"
                    :class="choiceClass(choice)"
                    @click="choose(choice)"
                >
                    <span
                        class="flex size-6 shrink-0 items-center justify-center rounded-md border text-xs text-muted-foreground"
                        >{{ index + 1 }}</span
                    >
                    <span>{{ choice }}</span>
                </button>
            </div>
        </template>

        <GameOver
            v-else
            :score="score"
            :correct="correct"
            :missed="missed"
            :best="best"
            :previous-best="previousBest"
            :is-new-best="isNewBest"
            :games-href="gamesHref"
            @again="start"
        />
    </div>
</template>

<style scoped>
@keyframes shake {
    0%,
    100% {
        margin-left: 0;
    }
    25% {
        margin-left: -6px;
    }
    75% {
        margin-left: 6px;
    }
}
</style>
