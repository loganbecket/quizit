<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Star, Trophy } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { formatScore } from '@/lib/games';
import type { DeckCard } from '@/types';

const props = defineProps<{
    score: number;
    correct: number;
    missed: DeckCard[];
    best: number | null;
    previousBest: number | null;
    isNewBest: boolean;
    gamesHref: string;
}>();

defineEmits<{ again: [] }>();

// For example, "1,250 points, a new high score!"
const headline = computed(() => {
    const points = `${formatScore(props.score)} ${props.score === 1 ? 'point' : 'points'}`;

    if (!props.isNewBest || props.score === 0) {
        return `${points}.`;
    }

    return props.previousBest === null
        ? `${points}, your first score!`
        : `${points}, a new high score!`;
});
</script>

<template>
    <div class="grid gap-6">
        <div
            class="grid justify-items-center gap-4 rounded-2xl border bg-card p-8 text-center shadow-sm"
        >
            <Star
                v-if="isNewBest && score > 0"
                class="size-10 fill-amber-400 text-amber-500"
            />
            <Trophy v-else class="size-10 text-primary" />
            <p class="text-2xl font-semibold">{{ headline }}</p>
            <p class="text-muted-foreground">
                {{ correct }} right, {{ missed.length }}
                {{ missed.length === 1 ? 'term' : 'terms' }} missed.
                <template v-if="previousBest !== null && !isNewBest">
                    Your high score is {{ formatScore(best ?? 0) }}.</template
                >
                <template v-else-if="previousBest !== null && score > 0">
                    Your old high score was
                    {{ formatScore(previousBest) }}.</template
                >
            </p>
            <div class="flex flex-wrap justify-center gap-2">
                <Button @click="$emit('again')">Play again</Button>
                <Button variant="outline" as-child>
                    <Link :href="gamesHref">More games</Link>
                </Button>
            </div>
        </div>

        <section v-if="missed.length" class="grid gap-3">
            <h2 class="flat-panel text-lg font-semibold">Terms to review</h2>
            <ul class="grid gap-2">
                <li
                    v-for="card in missed"
                    :key="card.id"
                    class="grid gap-1 rounded-xl border bg-card p-4 md:grid-cols-[1fr_2fr] md:gap-6"
                >
                    <span class="font-medium">{{ card.term }}</span>
                    <span class="text-muted-foreground">{{
                        card.definition
                    }}</span>
                </li>
            </ul>
        </section>
    </div>
</template>
