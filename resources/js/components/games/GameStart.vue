<script setup lang="ts">
import type { Component } from 'vue';
import { Button } from '@/components/ui/button';

defineProps<{
    icon: Component;
    title: string;
}>();

defineEmits<{ start: [] }>();
</script>

<template>
    <div
        class="grid justify-items-center gap-4 rounded-2xl border bg-card p-8 text-center shadow-sm"
    >
        <component :is="icon" class="size-10 text-primary" />
        <p class="text-2xl font-semibold">{{ title }}</p>
        <div class="grid max-w-md gap-2 text-muted-foreground">
            <slot />
        </div>
        <Button size="lg" @click="$emit('start')">Start game</Button>
    </div>
</template>
