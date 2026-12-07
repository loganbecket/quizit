<script setup lang="ts">
import { Head, setLayoutProps } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import StudySetForm from '@/components/StudySetForm.vue';
import { edit } from '@/routes/sets';
import type { CourseOption, StudyCard, StudySet } from '@/types';
import { setCrumbs } from '@/lib/breadcrumbs';

const props = defineProps<{
    studySet: StudySet;
    cards: StudyCard[];
    courses: CourseOption[];
    vocabularyWordIds: number[];
}>();

setLayoutProps({
    breadcrumbs: setCrumbs(props.studySet, {
        title: 'Edit',
        href: edit(props.studySet.id),
    }),
});
</script>

<template>
    <Head :title="`Edit ${studySet.title}`" />

    <div class="mx-auto w-full max-w-4xl p-4 md:p-6">
        <Heading title="Edit set" />
        <StudySetForm
            :study-set="studySet"
            :cards="cards"
            :courses="courses"
            :vocabulary-word-ids="vocabularyWordIds"
        />
    </div>
</template>
