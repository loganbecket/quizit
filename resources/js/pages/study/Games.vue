<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { CloudRain, Orbit, Puzzle, Trophy, Zap } from '@lucide/vue';
import type { Component } from 'vue';
import Heading from '@/components/Heading.vue';
import { deckCrumbs } from '@/lib/breadcrumbs';
import { formatScore } from '@/lib/games';
import { formatSeconds } from '@/lib/match';
import type { DeckInfo } from '@/types';

type GameTile = {
    key: string;
    title: string;
    description: string;
    href: string;
    // Match keeps a best time in milliseconds; the other games keep a high score.
    best: number | null;
    bestKind: 'time' | 'points';
};

const props = defineProps<{
    deck: DeckInfo;
    games: GameTile[];
    // How many terms the games are on, when they are on some of the deck's terms.
    focusCount: number | null;
}>();

setLayoutProps({
    breadcrumbs: deckCrumbs(props.deck, {
        title: 'Games',
        href: props.deck.urls.games,
    }),
});

const icons: Record<string, Component> = {
    match: Puzzle,
    'falling-words': CloudRain,
    'asteroid-tap': Orbit,
    blitz: Zap,
};

function bestLabel(game: GameTile): string | null {
    if (game.best === null) {
        return null;
    }

    return game.bestKind === 'time'
        ? `Best ${formatSeconds(game.best)} seconds`
        : `High score ${formatScore(game.best)}`;
}
</script>

<template>
    <Head :title="`Games: ${deck.title}`" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-8 p-4 md:p-6">
        <Heading
            :title="`Games: ${deck.title}`"
            :description="
                focusCount
                    ? `Play with the ${focusCount} chosen terms. These games keep no high scores.`
                    : 'Play with the terms in this deck and beat your high scores.'
            "
        />

        <div class="grid gap-4 sm:grid-cols-2">
            <Link
                v-for="game in games"
                :key="game.key"
                :href="game.href"
                class="flex items-center gap-4 rounded-xl border bg-card p-5 shadow-xs transition hover:border-primary/40 hover:shadow-md"
            >
                <component
                    :is="icons[game.key] ?? Puzzle"
                    class="size-8 shrink-0 text-primary"
                />
                <div class="grid gap-1">
                    <p class="font-semibold">{{ game.title }}</p>
                    <p class="text-sm text-muted-foreground">
                        {{ game.description }}
                    </p>
                    <p
                        v-if="bestLabel(game)"
                        class="flex items-center gap-1.5 text-sm text-muted-foreground"
                    >
                        <Trophy class="size-4 text-amber-500" />
                        {{ bestLabel(game) }}
                    </p>
                </div>
            </Link>
        </div>
    </div>
</template>
