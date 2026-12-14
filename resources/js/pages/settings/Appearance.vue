<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import DesignPicker from '@/components/DesignPicker.vue';
import Heading from '@/components/Heading.vue';
import ThemePicker from '@/components/ThemePicker.vue';
import { edit } from '@/routes/appearance';
import type { ThemeOptions } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Appearance settings',
                href: edit(),
            },
        ],
    },
});

defineProps<{
    themes: ThemeOptions;
    designs: { key: string; name: string }[];
}>();
</script>

<template>
    <Head title="Appearance settings" />

    <h1 class="sr-only">Appearance settings</h1>

    <div class="space-y-10">
        <div class="space-y-6">
            <Heading
                variant="small"
                title="Mode"
                description="Choose light or dark, or follow your device"
            />
            <AppearanceTabs />
        </div>

        <div class="space-y-6">
            <Heading
                variant="small"
                title="Theme"
                description="Each theme colors buttons, highlights, and backgrounds in both light and dark mode"
            />
            <ThemePicker :themes="themes" />
        </div>

        <div class="space-y-6">
            <Heading
                variant="small"
                title="Background design"
                description="A soft pattern behind every page, in your theme color"
            />
            <DesignPicker :designs="designs" />
        </div>
    </div>
</template>
