<script setup lang="ts">
import { computed } from 'vue';
import { avatarDataUri } from '@/lib/avatar';
import type { AvatarView } from '@/lib/avatar';
import type { AvatarChoices } from '@/types';

/**
 * A user's avatar as an image. The head view crops to the head, which reads better at
 * small sizes.
 */
const props = withDefaults(
    defineProps<{
        avatar: AvatarChoices;
        view?: AvatarView;
        alt?: string;
    }>(),
    { view: 'full', alt: '' },
);

const src = computed(() => avatarDataUri(props.avatar, props.view));
</script>

<template>
    <img :src="src" :alt="alt" draggable="false" class="block select-none" />
</template>
