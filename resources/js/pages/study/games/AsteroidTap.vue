<script setup lang="ts">
import { Head, setLayoutProps } from '@inertiajs/vue3';
import { Orbit } from '@lucide/vue';
import { useRafFn } from '@vueuse/core';
import { computed, ref } from 'vue';
import GameHeader from '@/components/games/GameHeader.vue';
import GameOver from '@/components/games/GameOver.vue';
import GameStart from '@/components/games/GameStart.vue';
import { useArcadeGame } from '@/composables/useArcadeGame';
import type { ArcadeGameProps } from '@/composables/useArcadeGame';
import { deckCrumbs } from '@/lib/breadcrumbs';
import { sounds } from '@/lib/gameSounds';
import {
    crossMilliseconds,
    isSameText,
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

type Rock = {
    id: number;
    cardId: string;
    text: string;
    isTarget: boolean;
    lane: number;
    // How far the rock has flown, from 0 just off one edge to 1 just off the other.
    progress: number;
    state: 'flying' | 'hit' | 'broken';
};

// The rows that rocks fly along, as a share of the play area's height.
const LANES = [14, 38, 62, 86];

const rocks = ref<Rock[]>([]);
const target = ref<DeckCard | null>(null);
// Shown in place of the definition for a moment, such as the term that got away.
const notice = ref<string | null>(null);
let targetLaunched = false;
let targetLaunchAt = 0;
// How far the last rock in each lane must fly before another one starts there.
let laneGaps = LANES.map(() => 0.5);
let nextRockId = 0;
let clock = 0;
// Each notice gets a number, so that clearing an old one leaves a newer one alone.
let noticeId = 0;

function showNotice(text: string, milliseconds: number): void {
    const id = ++noticeId;
    notice.value = text;
    setTimeout(() => {
        if (id === noticeId) {
            notice.value = null;
        }
    }, milliseconds);
}

function clearNotice(): void {
    noticeId++;
    notice.value = null;
}

// Odd lanes fly right to left.
function direction(lane: number): 1 | -1 {
    return lane % 2 === 0 ? 1 : -1;
}

function rockStyle(rock: Rock): Record<string, string> {
    const travel = -12 + rock.progress * 124;

    return {
        left: `${direction(rock.lane) === 1 ? travel : 100 - travel}%`,
        top: `${LANES[rock.lane]}%`,
    };
}

function laneIsClear(lane: number, gap: number): boolean {
    const inLane = rocks.value.filter((rock) => rock.lane === lane);

    return inLane.every((rock) => rock.progress > gap);
}

function launch(
    card: { id: string; term: string },
    isTarget: boolean,
    lane: number,
): void {
    rocks.value.push({
        id: nextRockId++,
        cardId: card.id,
        text: card.term,
        isTarget,
        lane,
        progress: 0,
        state: 'flying',
    });
    laneGaps[lane] = 0.45 + Math.random() * 0.4;
}

function newTarget(delay: number): void {
    target.value = nextCard(arcade.pool.value, [
        ...rocks.value.map((rock) => rock.cardId),
        ...(target.value ? [target.value.id] : []),
    ]);
    targetLaunched = false;
    targetLaunchAt = clock + delay;
}

function decoyFor(current: DeckCard): DeckCard | null {
    const others = arcade.deck.value.filter(
        (card) => !isSameText(card.term, current.term),
    );

    return others.length
        ? others[Math.floor(Math.random() * others.length)]
        : null;
}

const { pause, resume } = useRafFn(
    ({ delta, timestamp }) => {
        clock = timestamp;

        if (phase.value !== 'playing' || target.value === null) {
            return;
        }

        const step = Math.min(delta, 50) / crossMilliseconds(correct.value);

        for (const rock of rocks.value) {
            if (rock.state === 'flying') {
                rock.progress += step;
            }
        }

        const escaped = rocks.value.find(
            (rock) =>
                rock.isTarget && rock.state === 'flying' && rock.progress >= 1,
        );
        rocks.value = rocks.value.filter((rock) => rock.progress < 1);

        if (escaped) {
            showNotice(`It was "${escaped.text}".`, 1800);

            if (!arcade.scoreMiss(target.value)) {
                pause();

                return;
            }

            newTarget(1800);
        }

        if (!targetLaunched && clock >= targetLaunchAt) {
            const open = LANES.map((_, lane) => lane).filter((lane) =>
                laneIsClear(lane, 0.3),
            );

            if (open.length) {
                launch(
                    target.value,
                    true,
                    open[Math.floor(Math.random() * open.length)],
                );
                targetLaunched = true;
            }
        }

        LANES.forEach((_, lane) => {
            if (laneIsClear(lane, laneGaps[lane]) && Math.random() < 0.03) {
                const decoy = decoyFor(target.value!);

                if (decoy) {
                    launch(decoy, false, lane);
                }
            }
        });
    },
    { immediate: false },
);

function start(): void {
    arcade.start();
    rocks.value = [];
    clearNotice();
    laneGaps = LANES.map(() => 0.5);
    target.value = null;
    newTarget(300);
    resume();
}

function remove(rock: Rock): void {
    setTimeout(() => {
        rocks.value = rocks.value.filter((other) => other.id !== rock.id);
    }, 450);
}

function tap(rock: Rock): void {
    if (
        phase.value !== 'playing' ||
        rock.state !== 'flying' ||
        target.value === null ||
        // Between definitions, a tap counts for nothing.
        !targetLaunched
    ) {
        return;
    }

    if (rock.isTarget) {
        rock.state = 'hit';
        sounds.explode();
        arcade.scoreRight(quickPoints(rock.progress));
        clearNotice();
        remove(rock);
        newTarget(500);

        return;
    }

    rock.state = 'broken';
    remove(rock);

    if (!arcade.scoreMiss(target.value)) {
        pause();
    }
}

function rockClass(rock: Rock): string {
    if (rock.state === 'hit') {
        return 'scale-150 opacity-0 border-green-400 bg-green-500/40';
    }

    if (rock.state === 'broken') {
        return 'scale-75 opacity-0 border-red-400 bg-red-500/50';
    }

    return 'hover:border-amber-300';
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
            :icon="Orbit"
            :title="props.game.title"
            @start="start"
        >
            <p>
                A definition shows at the top, and asteroids with terms fly
                across space. Tap the asteroid with the right term. The sooner
                you tap, the more points you get.
            </p>
            <p>
                A wrong tap or a right asteroid that flies away costs one of
                your three lives. The asteroids speed up as you go.
            </p>
        </GameStart>

        <template v-else-if="phase === 'playing'">
            <div
                class="min-h-20 rounded-2xl border p-4 text-center transition-colors"
                :class="
                    notice
                        ? 'border-red-500 bg-red-500/10'
                        : 'bg-card shadow-sm'
                "
                aria-live="polite"
            >
                <p
                    class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                >
                    {{ notice ? 'It got away' : 'Find the term for' }}
                </p>
                <p class="mt-1 text-lg font-semibold">
                    {{ notice ?? target?.definition }}
                </p>
            </div>

            <div
                class="space relative h-[52vh] min-h-72 touch-manipulation overflow-hidden rounded-2xl border bg-slate-950 select-none"
            >
                <button
                    v-for="rock in rocks"
                    :key="rock.id"
                    type="button"
                    class="rock absolute max-w-40 -translate-x-1/2 -translate-y-1/2 border-2 border-stone-400/60 bg-stone-600 px-4 py-3 text-sm leading-tight font-semibold text-white shadow-lg transition-[opacity,scale,background-color,border-color] duration-300 sm:max-w-52 sm:text-base"
                    :class="rockClass(rock)"
                    :style="rockStyle(rock)"
                    @pointerdown.prevent="tap(rock)"
                >
                    {{ rock.text }}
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
.space {
    background-image:
        radial-gradient(1px 1px at 10% 20%, #fff8, transparent),
        radial-gradient(1px 1px at 30% 70%, #fff6, transparent),
        radial-gradient(1.5px 1.5px at 55% 35%, #fff9, transparent),
        radial-gradient(1px 1px at 75% 80%, #fff6, transparent),
        radial-gradient(1.5px 1.5px at 85% 15%, #fff8, transparent),
        radial-gradient(1px 1px at 20% 90%, #fff5, transparent),
        radial-gradient(1px 1px at 65% 55%, #fff5, transparent),
        radial-gradient(1px 1px at 45% 10%, #fff7, transparent);
}

.rock {
    border-radius: 46% 54% 42% 58% / 55% 45% 55% 45%;
    background-image: radial-gradient(
        circle at 30% 30%,
        #a8a29e55,
        transparent 60%
    );
}
</style>
