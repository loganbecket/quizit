<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { ClipboardCheck } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import ResultsDashboard from '@/components/ResultsDashboard.vue';
import { Button } from '@/components/ui/button';
import { deckCrumbs } from '@/lib/breadcrumbs';
import type {
    CardToReview,
    DeckInfo,
    KindAccuracy,
    ResultAttempt,
    ResultStats,
} from '@/types';

const props = defineProps<{
    deck: DeckInfo;
    attempts: ResultAttempt[];
    stats: ResultStats;
    byKind: KindAccuracy[];
    cardsToReview: CardToReview[];
}>();

setLayoutProps({
    breadcrumbs: deckCrumbs(props.deck, {
        title: 'Results',
        href: props.deck.urls.results,
    }),
});
</script>

<template>
    <Head :title="`Results: ${deck.title}`" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-8 p-4 md:p-6">
        <div
            class="flat-panel mb-8 flex flex-wrap items-start justify-between gap-4"
        >
            <Heading
                class="mb-0!"
                :title="`Results: ${deck.title}`"
                description="Your practice test scores"
            />
            <Button as-child>
                <Link :href="deck.urls.test">
                    <ClipboardCheck />
                    Take a test
                </Link>
            </Button>
        </div>

        <ResultsDashboard
            :attempts="attempts"
            :stats="stats"
            :by-kind="byKind"
            :cards-to-review="cardsToReview"
        />
    </div>
</template>
