<script setup lang="ts">
import { Star } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { saveStars } from '@/lib/stars';

/**
 * A star that marks a term to study on its own. It changes at once and changes back if
 * the server does not save it.
 */
const props = defineProps<{
    /** The deck key, such as "c12" or "v5". */
    item: string;
}>();

const starred = defineModel<boolean>({ required: true });

async function toggle(): Promise<void> {
    const next = !starred.value;
    starred.value = next;

    if (!(await saveStars([props.item], next))) {
        starred.value = !next;
    }
}
</script>

<template>
    <Button
        type="button"
        variant="ghost"
        size="icon-sm"
        :aria-label="starred ? 'Unstar this term' : 'Star this term'"
        :aria-pressed="starred"
        :title="starred ? 'Starred' : 'Star to study it on its own'"
        @click.stop="toggle"
    >
        <Star
            :class="
                starred
                    ? 'fill-amber-400 text-amber-500'
                    : 'text-muted-foreground'
            "
        />
    </Button>
</template>
