<script setup lang="ts">
import { Heart, Trophy, Volume2, VolumeX } from '@lucide/vue';
import AvatarReaction from '@/components/AvatarReaction.vue';
import { soundOn } from '@/lib/gameSounds';
import { STARTING_LIVES, formatScore } from '@/lib/games';

defineProps<{
    title: string;
    score: number;
    best: number | null;
    // Null for a game without lives, such as the blitz.
    lives?: number | null;
    playing: boolean;
}>();
</script>

<template>
    <div class="flat-panel flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <AvatarReaction class="size-10" />
            <h1 class="text-xl font-semibold tracking-tight">{{ title }}</h1>
        </div>
        <div class="flex items-center gap-4 text-sm text-muted-foreground">
            <slot />
            <span
                v-if="lives != null && playing"
                class="flex items-center gap-0.5"
                :aria-label="`${lives} ${lives === 1 ? 'life' : 'lives'} left`"
            >
                <Heart
                    v-for="n in STARTING_LIVES"
                    :key="n"
                    class="size-5 transition"
                    :class="
                        n <= lives
                            ? 'fill-red-500 text-red-500'
                            : 'text-muted-foreground/40'
                    "
                />
            </span>
            <span
                v-if="playing"
                class="font-mono text-lg font-semibold text-foreground tabular-nums"
            >
                {{ formatScore(score) }}
            </span>
            <span v-if="best !== null" class="flex items-center gap-1.5">
                <Trophy class="size-4 text-amber-500" />
                Best {{ formatScore(best) }}
            </span>
            <button
                type="button"
                class="rounded-md p-1 hover:bg-muted hover:text-foreground"
                :aria-label="soundOn ? 'Turn sound off' : 'Turn sound on'"
                :aria-pressed="soundOn"
                @click="soundOn = !soundOn"
            >
                <Volume2 v-if="soundOn" class="size-5" />
                <VolumeX v-else class="size-5" />
            </button>
        </div>
    </div>
</template>
