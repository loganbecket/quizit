<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import StudySetForm from '@/components/StudySetForm.vue';
import { dashboard } from '@/routes';
import { create } from '@/routes/sets';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'My sets', href: dashboard() },
            { title: 'New set', href: create() },
        ],
    },
});
</script>

<template>
    <Head title="New set" />

    <div class="mx-auto w-full max-w-4xl p-4 md:p-6">
        <Heading
            title="Create a new set"
            description="Type your cards, or paste a list to import them all at once."
        />
        <StudySetForm />
    </div>
</template>
