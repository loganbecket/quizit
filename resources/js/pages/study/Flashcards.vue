<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    Check,
    Repeat,
    RotateCcw,
    Shuffle,
    Star,
    X,
} from '@lucide/vue';
import { useEventListener } from '@vueuse/core';
import { computed, ref } from 'vue';
import StarButton from '@/components/StarButton.vue';
import { Button } from '@/components/ui/button';
import { shuffle } from '@/lib/study';
import { deckCrumbs } from '@/lib/breadcrumbs';
import { recordStudyEvents } from '@/lib/studyEvents';
import type { DeckCard, DeckInfo } from '@/types';

const props = defineProps<{
    deck: DeckInfo;
    cards: DeckCard[];
    // Keys of the terms to study, such as the newest words. Empty means all of them.
    focus: string[];
}>();

setLayoutProps({
    breadcrumbs: deckCrumbs(props.deck, {
        title: 'Flashcards',
        href: props.deck.urls.flashcards,
    }),
});

type Pile = 'known' | 'learning';

// The terms to study: the chosen ones, or the whole deck.
const studyCards = computed(() =>
    props.focus.length
        ? props.cards.filter((card) => props.focus.includes(card.id))
        : props.cards,
);

// Stars change during study, so they live here, by card id.
const starred = ref<Record<string, boolean>>(
    Object.fromEntries(props.cards.map((card) => [card.id, card.starred])),
);
// "?starred=1" opens the flashcards on the starred terms only.
const starredOnly = ref(
    new URLSearchParams(window.location.search).get('starred') === '1' &&
        studyCards.value.some((card) => card.starred),
);
const starredCount = computed(
    () => Object.values(starred.value).filter(Boolean).length,
);

const deck = ref<DeckCard[]>(roundCards());
// Where the student sorted each card in this round, by card id.
const piles = ref<Record<string, Pile>>({});
const position = ref(0);
const isFlipped = ref(false);
const isShuffled = ref(false);
const showDefinitionFirst = ref(false);

const currentCard = computed(() => deck.value[position.value]);
const knownCount = computed(
    () => deck.value.filter((card) => piles.value[card.id] === 'known').length,
);
const learningCards = computed(() =>
    deck.value.filter((card) => piles.value[card.id] === 'learning'),
);
const unsortedCount = computed(
    () => deck.value.length - knownCount.value - learningCards.value.length,
);
const isFinished = computed(() => position.value >= deck.value.length);
const frontText = computed(() =>
    showDefinitionFirst.value
        ? currentCard.value?.definition
        : currentCard.value?.term,
);
const backText = computed(() =>
    showDefinitionFirst.value
        ? currentCard.value?.term
        : currentCard.value?.definition,
);

function flip(): void {
    if (!isFinished.value) {
        isFlipped.value = !isFlipped.value;
    }
}

function goTo(newPosition: number): void {
    if (newPosition < 0 || newPosition > deck.value.length) {
        return;
    }

    isFlipped.value = false;
    position.value = newPosition;
}

/**
 * Put the current card in a pile and move on. Each sort also counts, lightly, toward
 * how well the student knows the term: a test miss still outweighs "know it".
 */
function sort(pile: Pile): void {
    const card = currentCard.value;

    if (!card) {
        return;
    }

    piles.value[card.id] = pile;
    void recordStudyEvents([
        { item: card.id, source: 'flashcards', correct: pile === 'known' },
    ]);
    goTo(position.value + 1);
}

/**
 * The cards for a full round: every card, or only the starred ones.
 */
function roundCards(): DeckCard[] {
    const starredCards = studyCards.value.filter(
        (card) => starred.value[card.id],
    );

    if (starredOnly.value && starredCards.length === 0) {
        starredOnly.value = false;
    }

    return starredOnly.value ? starredCards : [...studyCards.value];
}

function toggleStarredOnly(): void {
    starredOnly.value = !starredOnly.value;
    restart();
}

function startRound(cards: readonly DeckCard[]): void {
    deck.value = isShuffled.value ? shuffle(cards) : [...cards];
    piles.value = {};
    goTo(0);
}

function restart(): void {
    startRound(roundCards());
}

function studyLearning(): void {
    startRound(learningCards.value);
}

function toggleShuffle(): void {
    isShuffled.value = !isShuffled.value;
    restart();
}

function toggleSides(): void {
    showDefinitionFirst.value = !showDefinitionFirst.value;
    isFlipped.value = false;
}

useEventListener(window, 'keydown', (event: KeyboardEvent) => {
    if (event.target instanceof HTMLElement && event.target.closest('button')) {
        if (event.key === ' ' || event.key === 'Enter') {
            return;
        }
    }

    if (
        event.key === ' ' ||
        event.key === 'ArrowUp' ||
        event.key === 'ArrowDown'
    ) {
        event.preventDefault();
        flip();
    } else if (event.key === 'ArrowRight') {
        goTo(position.value + 1);
    } else if (event.key === 'ArrowLeft') {
        goTo(position.value - 1);
    } else if (event.key === '1') {
        sort('learning');
    } else if (event.key === '2') {
        sort('known');
    }
});
</script>

<template>
    <Head :title="`Flashcards: ${props.deck.title}`" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
        <div
            class="flat-panel flex flex-wrap items-center justify-between gap-3"
        >
            <h1 class="text-xl font-semibold tracking-tight">
                {{ props.deck.title }}
            </h1>
            <div class="flex items-center gap-2">
                <Button
                    v-if="starredCount || starredOnly"
                    :variant="starredOnly ? 'default' : 'outline'"
                    size="sm"
                    :aria-pressed="starredOnly"
                    @click="toggleStarredOnly"
                >
                    <Star />
                    Starred only ({{ starredCount }})
                </Button>
                <Button
                    :variant="isShuffled ? 'default' : 'outline'"
                    size="sm"
                    @click="toggleShuffle"
                >
                    <Shuffle />
                    Shuffle
                </Button>
                <Button
                    :variant="showDefinitionFirst ? 'default' : 'outline'"
                    size="sm"
                    @click="toggleSides"
                >
                    <Repeat />
                    Definition first
                </Button>
            </div>
        </div>

        <div class="h-1.5 overflow-hidden rounded-full bg-muted">
            <div
                class="h-full bg-primary transition-all"
                :style="{
                    width: `${(Math.min(position, deck.length) / deck.length) * 100}%`,
                }"
            />
        </div>

        <div
            v-if="isFinished"
            class="flex min-h-80 flex-col items-center justify-center gap-4 rounded-2xl bg-card p-8 text-center shadow-md"
        >
            <p class="text-2xl font-semibold">
                You went through all {{ deck.length }} cards.
            </p>
            <p
                v-if="knownCount + learningCards.length > 0"
                class="text-muted-foreground"
            >
                You know {{ knownCount }}, and {{ learningCards.length }}
                {{ learningCards.length === 1 ? 'is' : 'are' }} still being
                learned<template v-if="unsortedCount > 0">
                    ({{ unsortedCount }} not sorted)</template
                >.
            </p>
            <div class="flex flex-wrap justify-center gap-2">
                <Button v-if="learningCards.length" @click="studyLearning">
                    <Repeat />
                    Study the {{ learningCards.length }} still learning
                </Button>
                <Button
                    :variant="learningCards.length ? 'outline' : 'default'"
                    @click="restart"
                >
                    <RotateCcw />
                    Go again
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="props.deck.urls.test"
                        >Take a practice test</Link
                    >
                </Button>
            </div>
        </div>

        <div v-else class="relative">
            <StarButton
                v-model="starred[currentCard!.id]"
                :item="currentCard!.id"
                class="absolute top-3 right-3 z-10"
            />
            <button
                type="button"
                class="group min-h-80 w-full perspective-[1600px]"
                :aria-label="
                    isFlipped ? 'Show front of card' : 'Show back of card'
                "
                @click="flip"
            >
                <div
                    class="relative grid min-h-80 w-full transition-transform duration-500 transform-3d"
                    :class="{ 'rotate-y-180': isFlipped }"
                >
                    <div
                        class="col-start-1 row-start-1 flex flex-col items-center justify-center gap-4 rounded-2xl bg-card p-8 shadow-md backface-hidden"
                    >
                        <span
                            class="text-xs tracking-wide text-muted-foreground uppercase"
                        >
                            {{ showDefinitionFirst ? 'Definition' : 'Term' }}
                        </span>
                        <p class="text-center text-2xl font-medium md:text-3xl">
                            {{ frontText }}
                        </p>
                    </div>
                    <div
                        class="col-start-1 row-start-1 flex rotate-y-180 flex-col items-center justify-center gap-4 rounded-2xl bg-card p-8 shadow-md backface-hidden"
                    >
                        <span
                            class="text-xs tracking-wide text-muted-foreground uppercase"
                        >
                            {{ showDefinitionFirst ? 'Term' : 'Definition' }}
                        </span>
                        <p class="text-center text-xl md:text-2xl">
                            {{ backText }}
                        </p>
                    </div>
                </div>
            </button>
        </div>

        <div class="flat-panel flex items-center justify-center gap-6">
            <Button
                variant="outline"
                size="icon-lg"
                class="rounded-full"
                :disabled="position === 0"
                aria-label="Previous card"
                @click="goTo(position - 1)"
            >
                <ArrowLeft />
            </Button>
            <span class="min-w-20 text-center text-sm text-muted-foreground">
                {{ Math.min(position + 1, deck.length) }} / {{ deck.length }}
            </span>
            <Button
                variant="outline"
                size="icon-lg"
                class="rounded-full"
                :disabled="isFinished"
                aria-label="Next card"
                @click="goTo(position + 1)"
            >
                <ArrowRight />
            </Button>
        </div>

        <div v-if="!isFinished" class="grid grid-cols-2 gap-3">
            <Button
                variant="outline"
                size="lg"
                class="border-red-500/40 text-red-700 hover:bg-red-500/10 dark:text-red-400"
                @click="sort('learning')"
            >
                <X />
                Still learning
                <span class="text-xs opacity-70">{{
                    learningCards.length
                }}</span>
            </Button>
            <Button
                variant="outline"
                size="lg"
                class="border-green-600/40 text-green-700 hover:bg-green-600/10 dark:text-green-400"
                @click="sort('known')"
            >
                <Check />
                Know it
                <span class="text-xs opacity-70">{{ knownCount }}</span>
            </Button>
        </div>

        <p class="flat-panel text-center text-xs text-muted-foreground">
            Click the card or press the space bar to flip it. Press 1 for still
            learning or 2 for know it. Use the arrow keys to move between cards
            without sorting.
        </p>
    </div>
</template>
