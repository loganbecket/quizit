<script setup lang="ts">
import { Head, setLayoutProps } from '@inertiajs/vue3';
import { Check, Timer, X, Zap } from '@lucide/vue';
import { useEventListener, useIntervalFn } from '@vueuse/core';
import { computed, ref } from 'vue';
import GameHeader from '@/components/games/GameHeader.vue';
import GameOver from '@/components/games/GameOver.vue';
import GameStart from '@/components/games/GameStart.vue';
import { Button } from '@/components/ui/button';
import { useArcadeGame } from '@/composables/useArcadeGame';
import type { ArcadeGameProps } from '@/composables/useArcadeGame';
import { deckCrumbs } from '@/lib/breadcrumbs';
import {
    BLITZ_MILLISECONDS,
    blitzMultiplier,
    blitzPrompt,
    nextCard,
} from '@/lib/games';
import type { BlitzPrompt } from '@/lib/games';
import type { DeckInfo } from '@/types';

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
const { phase, score, best, correct, missed, previousBest, isNewBest } = arcade;

const prompt = ref<BlitzPrompt | null>(null);
const streak = ref(0);
const endsAt = ref(0);
const now = ref(0);
// The card flashes green or red for a moment after each answer.
const flash = ref<'right' | 'wrong' | null>(null);
// After a wrong answer, the right pair shows below the card for a moment.
const correction = ref<string | null>(null);
// How far the card is dragged sideways, in pixels.
const dragX = ref(0);
let dragStart: number | null = null;
let flashId = 0;

const timeLeft = computed(() => Math.max(0, endsAt.value - now.value));
const multiplier = computed(() => blitzMultiplier(streak.value));

const { pause, resume } = useIntervalFn(
    () => {
        now.value = performance.now();

        if (phase.value === 'playing' && timeLeft.value === 0) {
            pause();
            void arcade.finish();
        }
    },
    100,
    { immediate: false },
);

function next(): void {
    const card = nextCard(
        arcade.pool.value,
        prompt.value ? [prompt.value.card.id] : [],
    );
    prompt.value = blitzPrompt(card, arcade.deck.value);
}

function start(): void {
    arcade.start();
    streak.value = 0;
    correction.value = null;
    flash.value = null;
    prompt.value = null;
    next();
    now.value = performance.now();
    endsAt.value = now.value + BLITZ_MILLISECONDS;
    resume();
}

function showFlash(kind: 'right' | 'wrong'): void {
    const id = ++flashId;
    flash.value = kind;
    setTimeout(() => {
        if (id === flashId) {
            flash.value = null;
        }
    }, 250);
}

function answer(saysMatch: boolean): void {
    if (phase.value !== 'playing' || prompt.value === null) {
        return;
    }

    const current = prompt.value;

    if (saysMatch === current.isMatch) {
        arcade.scoreRight(10 * multiplier.value);
        streak.value++;
        showFlash('right');
    } else {
        arcade.scoreMiss(current.card, { costsLife: false });
        streak.value = 0;
        showFlash('wrong');
        correction.value = `"${current.card.term}" means: ${current.card.definition}`;
    }

    next();
}

useEventListener(window, 'keydown', (event: KeyboardEvent) => {
    if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
        event.preventDefault();
        answer(event.key === 'ArrowRight');
    }
});

function dragBegin(event: PointerEvent): void {
    dragStart = event.clientX;
    (event.currentTarget as HTMLElement).setPointerCapture(event.pointerId);
}

function dragMove(event: PointerEvent): void {
    if (dragStart !== null) {
        dragX.value = event.clientX - dragStart;
    }
}

function dragEnd(): void {
    if (dragStart === null) {
        return;
    }

    dragStart = null;

    if (Math.abs(dragX.value) > 70) {
        answer(dragX.value > 0);
    }

    dragX.value = 0;
}

function cardClass(): string {
    if (flash.value === 'right') {
        return 'border-green-500 bg-green-500/10';
    }

    if (flash.value === 'wrong') {
        return 'border-red-500 bg-red-500/10';
    }

    if (dragX.value > 40) {
        return 'border-green-500/60';
    }

    return dragX.value < -40 ? 'border-red-500/60' : '';
}
</script>

<template>
    <Head :title="`${props.game.title}: ${deck.title}`" />

    <div class="mx-auto flex w-full max-w-2xl flex-col gap-4 p-4 md:p-6">
        <GameHeader
            :title="`${props.game.title}: ${deck.title}`"
            :score="score"
            :best="best"
            :playing="phase === 'playing'"
        >
            <span
                v-if="phase === 'playing'"
                class="flex items-center gap-1.5 font-mono text-lg tabular-nums"
                :class="timeLeft < 10_000 ? 'text-red-500' : 'text-foreground'"
            >
                <Timer class="size-5" />
                {{ Math.ceil(timeLeft / 1000) }}
            </span>
        </GameHeader>

        <GameStart
            v-if="phase === 'ready'"
            :icon="Zap"
            :title="props.game.title"
            @start="start"
        >
            <p>
                Each card shows a term and a definition. Say whether they match,
                as fast as you can, for 60 seconds.
            </p>
            <p>
                Five right in a row doubles your points, and ten triples them. A
                wrong answer starts the count over.
            </p>
            <p class="text-sm">
                Swipe right for a match and left for no match, or use the arrow
                keys.
            </p>
        </GameStart>

        <template v-else-if="phase === 'playing' && prompt">
            <div class="h-1.5 overflow-hidden rounded-full bg-muted">
                <div
                    class="h-full bg-primary transition-[width] duration-100 ease-linear"
                    :style="{
                        width: `${(timeLeft / BLITZ_MILLISECONDS) * 100}%`,
                    }"
                />
            </div>

            <div
                class="grid min-h-64 cursor-grab touch-none content-center gap-4 rounded-2xl border-2 bg-card p-6 text-center shadow-sm transition-colors select-none active:cursor-grabbing"
                :class="cardClass()"
                :style="{
                    transform: `translateX(${dragX}px) rotate(${dragX / 25}deg)`,
                }"
                @pointerdown="dragBegin"
                @pointermove="dragMove"
                @pointerup="dragEnd"
                @pointercancel="dragEnd"
            >
                <p class="text-2xl font-semibold">{{ prompt.card.term }}</p>
                <div class="mx-auto h-px w-16 bg-border" />
                <p class="text-lg text-muted-foreground">
                    {{ prompt.definition }}
                </p>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <Button
                    size="lg"
                    variant="outline"
                    class="h-14 border-red-500/40 text-base"
                    @click="answer(false)"
                >
                    <X class="text-red-500" />
                    No match
                </Button>
                <Button
                    size="lg"
                    variant="outline"
                    class="h-14 border-green-500/40 text-base"
                    @click="answer(true)"
                >
                    <Check class="text-green-500" />
                    Match
                </Button>
            </div>

            <div
                class="flat-panel flex min-h-12 flex-col items-center gap-1 text-center"
            >
                <p
                    v-if="multiplier > 1"
                    class="rounded-full bg-amber-500/15 px-3 py-0.5 text-sm font-semibold text-amber-600 dark:text-amber-400"
                >
                    {{ multiplier }}× points, {{ streak }} in a row
                </p>
                <p v-if="correction" class="text-sm text-muted-foreground">
                    {{ correction }}
                </p>
            </div>
        </template>

        <GameOver
            v-else-if="phase === 'finished'"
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
