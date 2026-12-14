<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Flame } from '@lucide/vue';
import { computed, onMounted } from 'vue';
import { celebrate } from '@/lib/confetti';
import { computeStreak, dayKey, isStreakMilestone } from '@/lib/streak';

/**
 * The student's daily streak and the last seven days of study.
 */
const props = defineProps<{
    studyHours: string[];
}>();

const streak = computed(() => computeStreak(props.studyHours));

const userId = usePage().props.auth.user.id;

// A streak milestone, such as 7 days, gets confetti once, on the day the student reaches it.
onMounted(() => {
    const { current, studiedToday } = streak.value;

    if (!studiedToday || !isStreakMilestone(current)) {
        return;
    }

    const key = `quizit:streak-confetti:${userId}:${current}:${dayKey(new Date())}`;

    if (localStorage.getItem(key)) {
        return;
    }

    localStorage.setItem(key, '1');
    celebrate();
});

const message = computed(() => {
    if (streak.value.studiedToday) {
        return 'You studied today. Come back tomorrow to keep it going.';
    }

    return streak.value.current
        ? 'Study today to keep your streak going.'
        : 'Study today to start a streak.';
});
</script>

<template>
    <div
        class="flex flex-wrap items-center justify-between gap-4 rounded-xl border bg-card p-5 shadow-xs"
    >
        <div class="flex items-center gap-4">
            <Flame
                class="size-10 shrink-0"
                :class="
                    streak.studiedToday
                        ? 'fill-orange-400 text-orange-500'
                        : 'text-muted-foreground'
                "
            />
            <div>
                <p class="text-lg font-semibold">
                    {{ streak.current }}-day streak
                </p>
                <p class="text-sm text-muted-foreground">
                    {{ message }}
                    <template v-if="streak.longest > streak.current">
                        Your longest is {{ streak.longest }} days.
                    </template>
                </p>
            </div>
        </div>
        <ol class="flex gap-2" aria-label="The last seven days">
            <li
                v-for="day in streak.week"
                :key="day.key"
                class="flex flex-col items-center gap-1 text-xs text-muted-foreground"
            >
                <span
                    class="size-6 rounded-full border"
                    :class="
                        day.studied
                            ? 'border-orange-500 bg-orange-400'
                            : 'bg-muted'
                    "
                    :title="`${day.key}: ${day.studied ? 'studied' : 'no study'}`"
                />
                {{ day.label }}
            </li>
        </ol>
    </div>
</template>
