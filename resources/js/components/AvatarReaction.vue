<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import UserAvatar from '@/components/UserAvatar.vue';
import { withMood } from '@/lib/avatar';
import type { AvatarMood } from '@/lib/avatar';
import { avatarReaction } from '@/lib/avatarReaction';

/**
 * The student's avatar, making a face when they answer. It hops for a right answer and
 * shakes for a miss. A fixed mood, such as for a test score, replaces the live reaction.
 */
const props = defineProps<{
    mood?: AvatarMood | null;
}>();

const page = usePage();

const mood = computed(() => props.mood ?? avatarReaction.mood);
const avatar = computed(() =>
    withMood(page.props.auth.user.avatar, mood.value),
);
const motion = computed(() => {
    if (!mood.value) {
        return '';
    }

    return mood.value === 'wrong' ? 'avatar-shake' : 'avatar-hop';
});
</script>

<template>
    <span
        :key="avatarReaction.count"
        class="inline-block shrink-0"
        :class="motion"
        aria-hidden="true"
    >
        <UserAvatar
            :avatar="avatar"
            view="head"
            class="size-full overflow-hidden rounded-full"
        />
    </span>
</template>

<style scoped>
@keyframes avatar-hop {
    0%,
    100% {
        transform: translateY(0) scale(1);
    }
    40% {
        transform: translateY(-18%) scale(1.12) rotate(-6deg);
    }
}

@keyframes avatar-shake {
    0%,
    100% {
        transform: translateX(0);
    }
    20% {
        transform: translateX(-12%) rotate(-5deg);
    }
    40% {
        transform: translateX(10%) rotate(4deg);
    }
    60% {
        transform: translateX(-7%);
    }
    80% {
        transform: translateX(5%);
    }
}

.avatar-hop {
    animation: avatar-hop 450ms ease-out;
}

.avatar-shake {
    animation: avatar-shake 420ms ease-in-out;
}

@media (prefers-reduced-motion: reduce) {
    .avatar-hop,
    .avatar-shake {
        animation: none;
    }
}
</style>
