<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { Puzzle, Star, Timer, Trophy } from '@lucide/vue';
import { useIntervalFn } from '@vueuse/core';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import AvatarReaction from '@/components/AvatarReaction.vue';
import { react } from '@/lib/avatarReaction';
import { deckCrumbs } from '@/lib/breadcrumbs';
import { celebrate } from '@/lib/confetti';
import { postJson } from '@/lib/http';
import { buildBoard, formatSeconds, isPair } from '@/lib/match';
import type { MatchTile } from '@/lib/match';
import type { DeckCard, DeckInfo } from '@/types';

const props = defineProps<{
    deck: DeckInfo;
    cards: DeckCard[];
    // Keys of the terms to play with, such as the newest words. Empty means all of them.
    // A game on chosen terms keeps no best time.
    focus: string[];
    pairCount: number;
    bestMilliseconds: number | null;
    penaltyMilliseconds: number;
}>();

const gamesHref = computed(
    () =>
        props.deck.urls.games +
        (props.focus.length ? `?items=${props.focus.join(',')}` : ''),
);

setLayoutProps({
    breadcrumbs: deckCrumbs(
        props.deck,
        { title: 'Games', href: gamesHref.value },
        { title: 'Match', href: props.deck.urls.match },
    ),
});

type Phase = 'ready' | 'playing' | 'finished';

const phase = ref<Phase>('ready');
const tiles = ref<MatchTile[]>([]);
const matched = ref<Record<string, boolean>>({});
const selected = ref<MatchTile | null>(null);
// The two tiles of a wrong pair, shown red for a moment.
const wrong = ref<string[]>([]);
const mistakes = ref(0);
const startedAt = ref(0);
const now = ref(0);
const finalMilliseconds = ref(0);
const best = ref<number | null>(props.bestMilliseconds);
const isNewBest = ref(false);
const previousBest = ref<number | null>(null);

const elapsed = computed(() =>
    phase.value === 'finished'
        ? finalMilliseconds.value
        : Math.max(0, now.value - startedAt.value) +
          mistakes.value * props.penaltyMilliseconds,
);

const { pause, resume } = useIntervalFn(
    () => {
        now.value = performance.now();
    },
    100,
    { immediate: false },
);

function start(): void {
    tiles.value = buildBoard(
        props.focus.length
            ? props.cards.filter((card) => props.focus.includes(card.id))
            : props.cards,
        props.pairCount,
    );
    matched.value = {};
    selected.value = null;
    wrong.value = [];
    mistakes.value = 0;
    isNewBest.value = false;
    startedAt.value = performance.now();
    now.value = startedAt.value;
    phase.value = 'playing';
    resume();
}

function pick(tile: MatchTile): void {
    if (phase.value !== 'playing' || matched.value[tile.key]) {
        return;
    }

    wrong.value = [];

    if (selected.value === null || selected.value.key === tile.key) {
        selected.value = selected.value?.key === tile.key ? null : tile;

        return;
    }

    const first = selected.value;
    selected.value = null;

    if (isPair(first, tile)) {
        matched.value[first.key] = true;
        matched.value[tile.key] = true;
        react('right');

        if (Object.keys(matched.value).length === tiles.value.length) {
            void finish();
        }
    } else {
        mistakes.value++;
        react('wrong');
        wrong.value = [first.key, tile.key];
        setTimeout(() => {
            if (wrong.value.includes(tile.key)) {
                wrong.value = [];
            }
        }, 600);
    }
}

async function finish(): Promise<void> {
    pause();
    finalMilliseconds.value = Math.round(
        performance.now() -
            startedAt.value +
            mistakes.value * props.penaltyMilliseconds,
    );
    phase.value = 'finished';
    previousBest.value = best.value;

    if (props.focus.length) {
        return;
    }

    try {
        const result = await postJson<{
            best_milliseconds: number;
            is_new_best: boolean;
        }>(props.deck.urls.matchGames, {
            pair_count: tiles.value.length / 2,
            milliseconds: finalMilliseconds.value,
            mistakes: mistakes.value,
        });
        best.value = result.best_milliseconds;
        isNewBest.value = result.is_new_best;
    } catch {
        // The time just isn't saved. Compare with the best time on this page instead.
        isNewBest.value =
            best.value === null || finalMilliseconds.value < best.value;
        best.value = Math.min(
            best.value ?? finalMilliseconds.value,
            finalMilliseconds.value,
        );
    }

    if (isNewBest.value) {
        celebrate();
    }
}

// For example, "12.3 seconds, a new best!"
const headline = computed(() => {
    const time = `${formatSeconds(finalMilliseconds.value)} seconds`;

    if (!isNewBest.value) {
        return `${time}.`;
    }

    return previousBest.value === null
        ? `${time}, your first time!`
        : `${time}, a new best!`;
});

function tileClass(tile: MatchTile): string {
    if (matched.value[tile.key]) {
        return 'pointer-events-none scale-95 opacity-0';
    }

    if (wrong.value.includes(tile.key)) {
        return 'border-red-500 bg-red-500/10 animate-[shake_0.3s]';
    }

    if (selected.value?.key === tile.key) {
        return 'border-primary bg-primary/10 ring-2 ring-primary/40';
    }

    return 'hover:border-primary/50 hover:bg-muted/50';
}
</script>

<template>
    <Head :title="`Match: ${deck.title}`" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
        <div
            class="flat-panel flex flex-wrap items-center justify-between gap-3"
        >
            <div class="flex items-center gap-3">
                <AvatarReaction class="size-10" />
                <h1 class="text-xl font-semibold tracking-tight">
                    Match: {{ deck.title }}
                </h1>
            </div>
            <div class="flex items-center gap-4 text-sm text-muted-foreground">
                <span
                    v-if="phase !== 'ready'"
                    class="flex items-center gap-1.5 font-mono text-lg text-foreground tabular-nums"
                >
                    <Timer class="size-5" />
                    {{ formatSeconds(elapsed) }}
                </span>
                <span v-if="best !== null" class="flex items-center gap-1.5">
                    <Trophy class="size-4 text-amber-500" />
                    Best {{ formatSeconds(best) }}
                </span>
            </div>
        </div>

        <div
            v-if="phase === 'ready'"
            class="grid justify-items-center gap-4 rounded-2xl border bg-card p-8 text-center shadow-sm"
        >
            <Puzzle class="size-10 text-primary" />
            <p class="text-2xl font-semibold">Match the pairs</p>
            <p class="max-w-md text-muted-foreground">
                Click a term and then its definition to clear them. Clear all
                {{ pairCount }} pairs as fast as you can. Each wrong pair adds
                {{ penaltyMilliseconds / 1000 }} second to your time.
            </p>
            <Button size="lg" @click="start">Start game</Button>
        </div>

        <div
            v-else-if="phase === 'playing'"
            class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4"
        >
            <button
                v-for="tile in tiles"
                :key="tile.key"
                type="button"
                class="flex min-h-28 items-center justify-center rounded-xl border bg-card p-3 text-center shadow-xs transition-all duration-200"
                :class="[
                    tileClass(tile),
                    tile.side === 'term' ? 'font-medium' : 'text-sm',
                ]"
                :aria-pressed="selected?.key === tile.key"
                @click="pick(tile)"
            >
                {{ tile.text }}
            </button>
        </div>

        <div
            v-else
            class="grid justify-items-center gap-4 rounded-2xl border bg-card p-8 text-center shadow-sm"
        >
            <Star
                v-if="isNewBest"
                class="size-10 fill-amber-400 text-amber-500"
            />
            <Trophy v-else class="size-10 text-primary" />
            <p class="text-2xl font-semibold">{{ headline }}</p>
            <p class="text-muted-foreground">
                <template v-if="mistakes"
                    >{{ mistakes }}
                    {{ mistakes === 1 ? 'wrong pair' : 'wrong pairs' }} added
                    {{ (mistakes * penaltyMilliseconds) / 1000 }}
                    {{
                        mistakes * penaltyMilliseconds === 1000
                            ? 'second'
                            : 'seconds'
                    }}.</template
                >
                <template v-else>No wrong pairs.</template>
                <template v-if="previousBest !== null && !isNewBest">
                    Your best is {{ formatSeconds(best ?? 0) }}.</template
                >
                <template v-else-if="previousBest !== null">
                    Your old best was
                    {{ formatSeconds(previousBest) }}.</template
                >
            </p>
            <div class="flex flex-wrap justify-center gap-2">
                <Button @click="start">Play again</Button>
                <Button variant="outline" as-child>
                    <Link :href="gamesHref">More games</Link>
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="deck.urls.learn">Learn mode</Link>
                </Button>
            </div>
        </div>
    </div>
</template>

<style scoped>
@keyframes shake {
    0%,
    100% {
        transform: translateX(0);
    }
    25% {
        transform: translateX(-4px);
    }
    75% {
        transform: translateX(4px);
    }
}
</style>
