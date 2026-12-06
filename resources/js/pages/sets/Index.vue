<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Layers, Plus } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { scorePercent } from '@/lib/study';
import { dashboard } from '@/routes';
import { create, show } from '@/routes/sets';
import type { StudySetSummary } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'My sets', href: dashboard() }],
    },
});

defineProps<{
    studySets: StudySetSummary[];
}>();
</script>

<template>
    <Head title="My sets" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="My sets"
                description="Pick a set to study it with flashcards or a practice test."
            />
            <Button as-child>
                <Link :href="create()">
                    <Plus />
                    New set
                </Link>
            </Button>
        </div>

        <div
            v-if="studySets.length === 0"
            class="flex flex-col items-center gap-4 rounded-xl border border-dashed p-12 text-center"
        >
            <Layers class="size-10 text-muted-foreground" />
            <div>
                <p class="font-medium">You don't have any sets yet.</p>
                <p class="text-sm text-muted-foreground">
                    Create one by typing cards or pasting a list.
                </p>
            </div>
            <Button as-child>
                <Link :href="create()">Create your first set</Link>
            </Button>
        </div>

        <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Link
                v-for="studySet in studySets"
                :key="studySet.id"
                :href="show(studySet.id)"
                class="flex flex-col gap-3 rounded-xl border bg-card p-5 shadow-xs transition hover:border-primary/40 hover:shadow-md"
            >
                <h2 class="line-clamp-2 font-semibold">
                    {{ studySet.title }}
                </h2>
                <p
                    v-if="studySet.description"
                    class="line-clamp-2 text-sm text-muted-foreground"
                >
                    {{ studySet.description }}
                </p>
                <div
                    class="mt-auto flex items-center justify-between text-sm text-muted-foreground"
                >
                    <span>
                        {{ studySet.cards_count }}
                        {{ studySet.cards_count === 1 ? 'card' : 'cards' }}
                    </span>
                    <span v-if="studySet.last_score">
                        Last test: {{ scorePercent(studySet.last_score) }}%
                    </span>
                </div>
            </Link>
        </div>
    </div>
</template>
