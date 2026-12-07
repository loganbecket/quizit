<script setup lang="ts">
import { useResizeObserver } from '@vueuse/core';
import { computed, ref } from 'vue';
import { formatTakenAt, scorePercent } from '@/lib/study';
import type { TestAttempt } from '@/types';

/**
 * A line chart of test scores, oldest first, from 0% to 100%.
 * Hover, touch, or arrow keys move a crosshair that shows each test's details.
 */
const props = defineProps<{
    attempts: TestAttempt[];
}>();

const container = ref<HTMLElement | null>(null);
const width = ref(640);
const height = 240;
const padding = { top: 16, right: 48, bottom: 32, left: 44 };
const activeIndex = ref<number | null>(null);

useResizeObserver(container, (entries) => {
    width.value = Math.max(280, entries[0].contentRect.width);
});

const plotWidth = computed(() => width.value - padding.left - padding.right);
const plotHeight = height - padding.top - padding.bottom;
const gridValues = [0, 25, 50, 75, 100];

const points = computed(() => {
    const count = props.attempts.length;

    return props.attempts.map((attempt, index) => ({
        attempt,
        percent: scorePercent(attempt),
        x:
            padding.left +
            (count === 1
                ? plotWidth.value / 2
                : (index / (count - 1)) * plotWidth.value),
        y:
            padding.top +
            plotHeight -
            (scorePercent(attempt) / 100) * plotHeight,
    }));
});

const linePath = computed(() =>
    points.value
        .map(
            (point, index) =>
                `${index === 0 ? 'M' : 'L'}${point.x.toFixed(1)},${point.y.toFixed(1)}`,
        )
        .join(' '),
);

const areaPath = computed(() => {
    if (points.value.length < 2) {
        return '';
    }

    const baseline = padding.top + plotHeight;
    const first = points.value[0];
    const last = points.value.at(-1)!;

    return `${linePath.value} L${last.x.toFixed(1)},${baseline} L${first.x.toFixed(1)},${baseline} Z`;
});

const showMarkers = computed(() => points.value.length <= 40);
const lastPoint = computed(() => points.value.at(-1));
const activePoint = computed(() =>
    activeIndex.value === null ? null : points.value[activeIndex.value],
);

const xLabels = computed(() => {
    const count = points.value.length;

    if (count === 0) {
        return [];
    }

    const indexes = count === 1 ? [0] : [0, count - 1];

    return indexes.map((index) => ({
        x: points.value[index].x,
        anchor:
            count === 1 ? 'middle' : index === 0 ? 'start' : ('end' as const),
        text: shortDate(points.value[index].attempt),
    }));
});

const tooltipStyle = computed(() => {
    if (!activePoint.value) {
        return {};
    }

    const flip = activePoint.value.x > width.value - 180;

    return {
        left: `${activePoint.value.x}px`,
        top: `${Math.max(0, activePoint.value.y - 12)}px`,
        transform: flip
            ? 'translate(calc(-100% - 12px), -100%)'
            : 'translate(12px, -100%)',
    };
});

function shortDate(attempt: TestAttempt): string {
    return attempt.taken_at
        ? new Date(attempt.taken_at).toLocaleDateString(undefined, {
              month: 'short',
              day: 'numeric',
          })
        : '';
}

function nearestIndex(clientX: number): number {
    const rect = container.value!.getBoundingClientRect();
    const x = clientX - rect.left;
    let best = 0;

    points.value.forEach((point, index) => {
        if (Math.abs(point.x - x) < Math.abs(points.value[best].x - x)) {
            best = index;
        }
    });

    return best;
}

function onPointerMove(event: PointerEvent): void {
    activeIndex.value = nearestIndex(event.clientX);
}

function onKeydown(event: KeyboardEvent): void {
    const last = points.value.length - 1;
    const current = activeIndex.value ?? last;

    if (event.key === 'ArrowLeft') {
        activeIndex.value = Math.max(0, current - 1);
        event.preventDefault();
    } else if (event.key === 'ArrowRight') {
        activeIndex.value = Math.min(last, current + 1);
        event.preventDefault();
    } else if (event.key === 'Home') {
        activeIndex.value = 0;
        event.preventDefault();
    } else if (event.key === 'End') {
        activeIndex.value = last;
        event.preventDefault();
    }
}
</script>

<template>
    <div ref="container" class="relative w-full min-w-0">
        <svg
            :width="width"
            :height="height"
            class="block overflow-visible"
            role="img"
            :aria-label="`Test scores over time. ${attempts.length} tests. Latest score ${lastPoint?.percent}%.`"
        >
            <!-- Gridlines and y-axis labels -->
            <g v-for="value in gridValues" :key="value">
                <line
                    :x1="padding.left"
                    :x2="width - padding.right"
                    :y1="padding.top + plotHeight - (value / 100) * plotHeight"
                    :y2="padding.top + plotHeight - (value / 100) * plotHeight"
                    class="stroke-border"
                    stroke-width="1"
                />
                <text
                    :x="padding.left - 8"
                    :y="padding.top + plotHeight - (value / 100) * plotHeight"
                    text-anchor="end"
                    dominant-baseline="middle"
                    class="fill-muted-foreground text-xs tabular-nums"
                >
                    {{ value }}%
                </text>
            </g>

            <!-- X-axis labels: first and latest test only -->
            <text
                v-for="label in xLabels"
                :key="label.anchor"
                :x="label.x"
                :y="height - 8"
                :text-anchor="label.anchor"
                class="fill-muted-foreground text-xs"
            >
                {{ label.text }}
            </text>

            <!-- Area wash and line -->
            <path
                v-if="areaPath"
                :d="areaPath"
                class="fill-[#257de0]/10 dark:fill-[#338ced]/10"
            />
            <path
                :d="linePath"
                fill="none"
                stroke-width="2"
                stroke-linejoin="round"
                stroke-linecap="round"
                class="stroke-[#257de0] dark:stroke-[#338ced]"
            />

            <!-- Crosshair -->
            <line
                v-if="activePoint"
                :x1="activePoint.x"
                :x2="activePoint.x"
                :y1="padding.top"
                :y2="padding.top + plotHeight"
                class="stroke-muted-foreground/60"
                stroke-width="1"
            />

            <!-- Markers with a ring in the card color -->
            <template v-for="(point, index) in points" :key="point.attempt.id">
                <circle
                    v-if="
                        showMarkers ||
                        index === points.length - 1 ||
                        index === activeIndex
                    "
                    :cx="point.x"
                    :cy="point.y"
                    :r="index === activeIndex ? 5 : 4"
                    stroke-width="2"
                    class="fill-[#257de0] stroke-card dark:fill-[#338ced]"
                />
            </template>

            <!-- Latest score at the end of the line -->
            <text
                v-if="lastPoint"
                :x="lastPoint.x + 10"
                :y="lastPoint.y"
                dominant-baseline="middle"
                class="fill-foreground text-sm font-semibold"
            >
                {{ lastPoint.percent }}%
            </text>

            <!-- Hit area: the pointer only needs to be near a test -->
            <rect
                :x="padding.left - 12"
                :y="0"
                :width="plotWidth + 24"
                :height="height"
                fill="transparent"
                tabindex="0"
                class="cursor-crosshair outline-none focus-visible:stroke-ring"
                aria-label="Use the left and right arrow keys to step through the tests."
                @pointermove="onPointerMove"
                @pointerdown="onPointerMove"
                @pointerleave="activeIndex = null"
                @focus="activeIndex = points.length - 1"
                @blur="activeIndex = null"
                @keydown="onKeydown"
            />
        </svg>

        <div
            v-if="activePoint"
            class="pointer-events-none absolute z-10 rounded-md border bg-popover px-3 py-2 text-sm whitespace-nowrap text-popover-foreground shadow-md"
            :style="tooltipStyle"
            role="status"
        >
            <p class="text-base font-semibold">{{ activePoint.percent }}%</p>
            <p class="text-muted-foreground">
                {{ activePoint.attempt.correct_count }} of
                {{ activePoint.attempt.question_count }} correct
            </p>
            <p class="text-muted-foreground">
                {{ formatTakenAt(activePoint.attempt) }}
            </p>
        </div>
    </div>
</template>
