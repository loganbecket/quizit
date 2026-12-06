<script setup lang="ts">
import { Head, setLayoutProps } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import StudySetForm from '@/components/StudySetForm.vue';
import { dashboard } from '@/routes';
import { edit, show } from '@/routes/sets';
import type { StudyCard, StudySet } from '@/types';

const props = defineProps<{
    studySet: StudySet;
    cards: StudyCard[];
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'My sets', href: dashboard() },
        { title: props.studySet.title, href: show(props.studySet.id) },
        { title: 'Edit', href: edit(props.studySet.id) },
    ],
});
</script>

<template>
    <Head :title="`Edit ${studySet.title}`" />

    <div class="mx-auto w-full max-w-4xl p-4 md:p-6">
        <Heading title="Edit set" />
        <StudySetForm :study-set="studySet" :cards="cards" />
    </div>
</template>
