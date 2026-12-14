<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import { ref, watch } from 'vue';
import { update } from '@/routes/appearance';

/**
 * The designs that can show behind the page. Each tile previews its design in the current
 * theme color. A choice saves right away.
 */
defineProps<{
    designs: { key: string; name: string }[];
}>();

const page = usePage();
const selected = ref(page.props.auth.user.background_design ?? 'none');

watch(
    () => page.props.auth.user.background_design,
    (design) => {
        selected.value = design ?? 'none';
    },
);

function choose(key: string): void {
    if (key === selected.value) {
        return;
    }

    selected.value = key;
    router.patch(
        update.url(),
        { background_design: key },
        { preserveScroll: true, preserveState: true },
    );
}
</script>

<template>
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <button
            v-for="design in designs"
            :key="design.key"
            type="button"
            class="group grid gap-2 rounded-xl p-1.5 text-left outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
            :aria-pressed="selected === design.key"
            @click="choose(design.key)"
        >
            <span
                class="relative block h-16 overflow-hidden rounded-lg border-2 bg-background transition"
                :class="[
                    selected === design.key
                        ? 'border-primary'
                        : 'border-border group-hover:border-muted-foreground/40',
                    design.key === 'none' ? '' : 'bg-design',
                ]"
                :data-design="design.key"
            />
            <span class="flex items-center gap-1.5 px-0.5 text-sm">
                {{ design.name }}
                <Check
                    v-if="selected === design.key"
                    class="size-4 text-primary"
                />
            </span>
        </button>
    </div>
</template>
