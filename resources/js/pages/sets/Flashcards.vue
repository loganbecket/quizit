<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Repeat, RotateCcw, Shuffle } from '@lucide/vue';
import { useEventListener } from '@vueuse/core';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { shuffle } from '@/lib/study';
import { dashboard } from '@/routes';
import { flashcards, show, test } from '@/routes/sets';
import type { StudyCard, StudySet } from '@/types';

const props = defineProps<{
    studySet: StudySet;
    cards: StudyCard[];
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'My sets', href: dashboard() },
        { title: props.studySet.title, href: show(props.studySet.id) },
        { title: 'Flashcards', href: flashcards(props.studySet.id) },
    ],
});

const deck = ref<StudyCard[]>([...props.cards]);
const position = ref(0);
const isFlipped = ref(false);
const isShuffled = ref(false);
const showDefinitionFirst = ref(false);

const currentCard = computed(() => deck.value[position.value]);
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

function restart(): void {
    deck.value = isShuffled.value ? shuffle(props.cards) : [...props.cards];
    goTo(0);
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
    }
});
</script>

<template>
    <Head :title="`Flashcards: ${studySet.title}`" />

    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-xl font-semibold tracking-tight">
                {{ studySet.title }}
            </h1>
            <div class="flex items-center gap-2">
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
            class="flex min-h-80 flex-col items-center justify-center gap-4 rounded-2xl border bg-card p-8 text-center shadow-sm"
        >
            <p class="text-2xl font-semibold">
                You went through all {{ deck.length }} cards.
            </p>
            <div class="flex flex-wrap justify-center gap-2">
                <Button @click="restart">
                    <RotateCcw />
                    Go again
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="test(studySet.id)">Take a practice test</Link>
                </Button>
            </div>
        </div>

        <button
            v-else
            type="button"
            class="group min-h-80 w-full perspective-[1600px]"
            :aria-label="isFlipped ? 'Show front of card' : 'Show back of card'"
            @click="flip"
        >
            <div
                class="relative grid min-h-80 w-full transition-transform duration-500 transform-3d"
                :class="{ 'rotate-y-180': isFlipped }"
            >
                <div
                    class="col-start-1 row-start-1 flex flex-col items-center justify-center gap-4 rounded-2xl border bg-card p-8 shadow-sm backface-hidden"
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
                    class="col-start-1 row-start-1 flex rotate-y-180 flex-col items-center justify-center gap-4 rounded-2xl border bg-card p-8 shadow-sm backface-hidden"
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

        <div class="flex items-center justify-center gap-6">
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

        <p class="text-center text-xs text-muted-foreground">
            Click the card or press the space bar to flip it. Use the arrow keys
            to move between cards.
        </p>
    </div>
</template>
