<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight, CircleCheck, CircleX } from '@lucide/vue';
import { computed, ref } from 'vue';
import ScoreChart from '@/components/ScoreChart.vue';
import { formatTakenAt, scorePercent } from '@/lib/study';
import { questionKinds } from '@/lib/testQuestions';
import { show as showAttempt } from '@/routes/test-attempts';
import type {
    CardToReview,
    KindAccuracy,
    QuestionKindName,
    ResultAttempt,
    ResultStats,
} from '@/types';

/**
 * Scores over time, accuracy by question type, the terms missed most, and the test
 * history for one set, vocabulary list, or course test.
 */
const props = defineProps<{
    attempts: ResultAttempt[];
    stats: ResultStats;
    byKind: KindAccuracy[];
    cardsToReview: CardToReview[];
}>();

const kindLabels = Object.fromEntries(
    questionKinds.map(({ kind, label }) => [kind, label]),
) as Record<QuestionKindName, string>;

const tiles = computed(() => [
    { label: 'Tests taken', value: String(props.stats.tests_taken) },
    { label: 'Latest score', value: percentText(props.stats.latest) },
    { label: 'Best score', value: percentText(props.stats.best) },
    { label: 'Average score', value: percentText(props.stats.average) },
]);

const history = computed(() => [...props.attempts].reverse());

const hoveredKind = ref<QuestionKindName | null>(null);

function percentText(value: number | null): string {
    return value === null ? '–' : `${value}%`;
}

function kindPercent(row: KindAccuracy): number {
    return Math.round((row.correct / row.total) * 100);
}

function kindList(attempt: ResultAttempt): string {
    return attempt.kinds.length
        ? attempt.kinds.map((kind) => kindLabels[kind]).join(', ')
        : '–';
}
</script>

<template>
    <div class="flex flex-col gap-8">
        <div
            v-if="attempts.length === 0"
            class="rounded-2xl border bg-card p-8 text-center text-muted-foreground"
        >
            You haven't taken this test yet. Your scores will show up here after
            your first test.
        </div>

        <template v-else>
            <dl class="grid grid-cols-2 gap-4 md:grid-cols-4">
                <div
                    v-for="tile in tiles"
                    :key="tile.label"
                    class="rounded-xl border bg-card p-4"
                >
                    <dt class="text-sm text-muted-foreground">
                        {{ tile.label }}
                    </dt>
                    <dd class="mt-1 text-3xl font-semibold">
                        {{ tile.value }}
                    </dd>
                </div>
            </dl>

            <section
                class="grid grid-cols-1 gap-3 rounded-2xl border bg-card p-5"
            >
                <div>
                    <h2 class="text-lg font-semibold">Score over time</h2>
                    <p class="text-sm text-muted-foreground">
                        Each point is one test. Open a test in the history below
                        to review its answers.
                    </p>
                </div>
                <ScoreChart :attempts="attempts" />
            </section>

            <div class="grid items-start gap-6 md:grid-cols-2">
                <section
                    v-if="byKind.length"
                    class="grid content-start gap-4 rounded-2xl border bg-card p-5"
                >
                    <div>
                        <h2 class="text-lg font-semibold">
                            Accuracy by question type
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            Share of answers that were right, across all tests.
                        </p>
                    </div>
                    <ul class="grid gap-3">
                        <li
                            v-for="row in byKind"
                            :key="row.kind"
                            class="relative grid gap-1.5 text-sm outline-none"
                            tabindex="0"
                            :aria-label="`${kindLabels[row.kind]}: ${kindPercent(row)}% right, ${row.correct} of ${row.total} answers`"
                            @pointerenter="hoveredKind = row.kind"
                            @pointerleave="hoveredKind = null"
                            @focus="hoveredKind = row.kind"
                            @blur="hoveredKind = null"
                        >
                            <div class="flex items-baseline justify-between">
                                <span>{{ kindLabels[row.kind] }}</span>
                                <span class="font-medium tabular-nums"
                                    >{{ kindPercent(row) }}%</span
                                >
                            </div>
                            <div class="h-5 w-full">
                                <div
                                    class="h-full rounded-r-[4px] bg-[#257de0] transition-opacity dark:bg-[#338ced]"
                                    :class="
                                        hoveredKind === row.kind
                                            ? 'opacity-80'
                                            : ''
                                    "
                                    :style="{
                                        width: `${Math.max(kindPercent(row), 1)}%`,
                                    }"
                                />
                            </div>
                            <div
                                v-if="hoveredKind === row.kind"
                                class="pointer-events-none absolute right-0 bottom-full z-10 mb-1 rounded-md border bg-popover px-3 py-2 whitespace-nowrap text-popover-foreground shadow-md"
                            >
                                <p class="font-semibold">
                                    {{ kindPercent(row) }}%
                                </p>
                                <p class="text-muted-foreground">
                                    {{ row.correct }} of {{ row.total }}
                                    answers right
                                </p>
                            </div>
                        </li>
                    </ul>
                </section>

                <section
                    class="grid content-start gap-4 rounded-2xl border bg-card p-5"
                    :class="byKind.length ? '' : 'md:col-span-2'"
                >
                    <div>
                        <h2 class="text-lg font-semibold">Cards to review</h2>
                        <p class="text-sm text-muted-foreground">
                            The cards that you miss most often.
                        </p>
                    </div>
                    <p
                        v-if="cardsToReview.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        You haven't missed any cards yet.
                    </p>
                    <ul v-else class="grid gap-2">
                        <li
                            v-for="card in cardsToReview"
                            :key="card.term"
                            class="grid gap-1 rounded-lg border p-3 text-sm"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <span class="font-medium">{{ card.term }}</span>
                                <span
                                    class="whitespace-nowrap text-muted-foreground tabular-nums"
                                    >Missed {{ card.missed }} of
                                    {{ card.asked }}</span
                                >
                            </div>
                            <p class="text-muted-foreground">
                                {{ card.definition }}
                            </p>
                            <p
                                class="flex items-center gap-1.5 text-xs text-muted-foreground"
                            >
                                <CircleCheck
                                    v-if="card.last_correct"
                                    class="size-3.5 text-green-600"
                                />
                                <CircleX v-else class="size-3.5 text-red-600" />
                                {{
                                    card.last_correct
                                        ? 'Right last time'
                                        : 'Missed last time'
                                }}
                            </p>
                        </li>
                    </ul>
                </section>
            </div>

            <section class="grid gap-3">
                <h2 class="flat-panel text-lg font-semibold">Test history</h2>
                <div class="overflow-x-auto rounded-xl border bg-card">
                    <table class="w-full text-sm">
                        <thead class="text-left text-muted-foreground">
                            <tr class="border-b">
                                <th class="px-4 py-3 font-medium">Date</th>
                                <th class="px-4 py-3 text-right font-medium">
                                    Score
                                </th>
                                <th class="px-4 py-3 text-right font-medium">
                                    Right
                                </th>
                                <th class="px-4 py-3 font-medium">
                                    Question types
                                </th>
                                <th class="px-4 py-3">
                                    <span class="sr-only">Review</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="attempt in history"
                                :key="attempt.id"
                                class="relative transition-colors hover:bg-muted/50"
                            >
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <!-- The link covers the whole row. -->
                                    <Link
                                        :href="showAttempt(attempt.id)"
                                        class="after:absolute after:inset-0"
                                        :aria-label="`Review the test from ${formatTakenAt(attempt)}`"
                                    >
                                        {{ formatTakenAt(attempt) }}
                                    </Link>
                                </td>
                                <td
                                    class="px-4 py-3 text-right font-medium tabular-nums"
                                >
                                    {{ scorePercent(attempt) }}%
                                </td>
                                <td
                                    class="px-4 py-3 text-right whitespace-nowrap text-muted-foreground tabular-nums"
                                >
                                    {{ attempt.correct_count }} /
                                    {{ attempt.question_count }}
                                </td>
                                <td class="px-4 py-3 text-muted-foreground">
                                    {{ kindList(attempt) }}
                                </td>
                                <td
                                    class="px-4 py-3 text-right whitespace-nowrap text-primary"
                                >
                                    Review
                                    <ChevronRight class="inline size-4" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </template>
    </div>
</template>
