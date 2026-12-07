<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import { ref, watch } from 'vue';
import { update } from '@/routes/appearance';
import type { ThemeOption, ThemeOptions } from '@/types';

/**
 * Preset themes with a small preview of each, then single accent colors. A choice saves
 * right away, and the server sends back the colors for the whole site.
 */
defineProps<{
    themes: ThemeOptions;
}>();

const page = usePage();
const selected = ref(page.props.auth.user.theme ?? 'classic');

watch(
    () => page.props.auth.user.theme,
    (theme) => {
        selected.value = theme ?? 'classic';
    },
);

function choose(key: string): void {
    if (key === selected.value) {
        return;
    }

    selected.value = key;
    router.patch(
        update.url(),
        { theme: key },
        { preserveScroll: true, preserveState: true },
    );
}

// Each preview reads its colors from these properties, so it shows the mode in use.
function previewStyle(theme: ThemeOption): Record<string, string> {
    const style: Record<string, string> = {};

    Object.entries(theme.light).forEach(([token, color]) => {
        style[`--pv-${token}`] = color;
    });
    Object.entries(theme.dark).forEach(([token, color]) => {
        style[`--pv-${token}-d`] = color;
    });

    return style;
}
</script>

<template>
    <div class="grid gap-6">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            <button
                v-for="theme in themes.presets"
                :key="theme.key"
                type="button"
                class="group grid gap-2 rounded-xl p-1.5 text-left outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                :aria-pressed="selected === theme.key"
                :style="previewStyle(theme)"
                @click="choose(theme.key)"
            >
                <span
                    class="flex h-20 overflow-hidden rounded-lg border-2 transition"
                    :class="
                        selected === theme.key
                            ? 'border-primary'
                            : 'border-border group-hover:border-muted-foreground/40'
                    "
                >
                    <span
                        class="flex w-1/3 flex-col gap-1.5 border-r border-(--pv-border) bg-(--pv-sidebar) p-2 dark:border-(--pv-border-d) dark:bg-(--pv-sidebar-d)"
                    >
                        <span
                            class="h-2 w-full rounded-sm bg-(--pv-accent) dark:bg-(--pv-accent-d)"
                        />
                        <span
                            class="h-2 w-2/3 rounded-sm bg-(--pv-border) dark:bg-(--pv-border-d)"
                        />
                    </span>
                    <span
                        class="flex flex-1 items-start bg-(--pv-background) p-2 dark:bg-(--pv-background-d)"
                    >
                        <span
                            class="flex w-full flex-col gap-1.5 rounded-md border border-(--pv-border) bg-(--pv-card) p-1.5 dark:border-(--pv-border-d) dark:bg-(--pv-card-d)"
                        >
                            <span
                                class="h-1.5 w-3/4 rounded-sm bg-(--pv-border) dark:bg-(--pv-border-d)"
                            />
                            <span
                                class="h-3 w-1/2 rounded-sm bg-(--pv-primary) dark:bg-(--pv-primary-d)"
                            />
                        </span>
                    </span>
                </span>
                <span class="flex items-center gap-1.5 px-0.5 text-sm">
                    {{ theme.name }}
                    <Check
                        v-if="selected === theme.key"
                        class="size-4 text-primary"
                    />
                </span>
            </button>
        </div>

        <div class="grid gap-3">
            <p class="text-sm font-medium">Or pick a color</p>
            <div class="flex flex-wrap gap-2.5">
                <button
                    v-for="swatch in themes.swatches"
                    :key="swatch.key"
                    type="button"
                    class="flex size-9 items-center justify-center rounded-full bg-(--pv-primary) text-white ring-offset-2 ring-offset-background transition outline-none hover:scale-110 focus-visible:ring-[3px] focus-visible:ring-ring dark:bg-(--pv-primary-d) dark:text-neutral-900"
                    :class="
                        selected === swatch.key ? 'ring-2 ring-primary' : ''
                    "
                    :style="previewStyle(swatch)"
                    :title="swatch.name"
                    :aria-label="swatch.name"
                    :aria-pressed="selected === swatch.key"
                    @click="choose(swatch.key)"
                >
                    <Check v-if="selected === swatch.key" class="size-4" />
                </button>
            </div>
        </div>
    </div>
</template>
