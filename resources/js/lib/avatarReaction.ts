import { readonly, ref } from 'vue';
import type { AvatarMood } from '@/lib/avatar';

/**
 * The face that the avatar on the page is making right now. Any page can make the avatar
 * react, and the face goes back to normal a moment later.
 */
const mood = ref<AvatarMood | null>(null);

// Goes up with each reaction, so the same reaction twice in a row still animates.
const count = ref(0);

let timer: ReturnType<typeof setTimeout> | undefined;

export function react(next: AvatarMood, milliseconds = 900): void {
    mood.value = next;
    count.value++;
    clearTimeout(timer);
    timer = setTimeout(() => {
        mood.value = null;
    }, milliseconds);
}

export const avatarReaction = readonly({ mood, count });
