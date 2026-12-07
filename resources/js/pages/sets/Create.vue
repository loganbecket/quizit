<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import StudySetForm from '@/components/StudySetForm.vue';
import { libraryCrumb } from '@/lib/breadcrumbs';
import { create } from '@/routes/sets';
import type { CourseOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [libraryCrumb, { title: 'New set', href: create() }],
    },
});

defineProps<{
    courses: CourseOption[];
    courseId: number | null;
    unitId: number | null;
}>();
</script>

<template>
    <Head title="New set" />

    <div class="mx-auto w-full max-w-4xl p-4 md:p-6">
        <Heading
            title="Create a new set"
            description="Type your cards, or paste a list to import them all at once."
        />
        <StudySetForm
            :courses="courses"
            :course-id="courseId"
            :unit-id="unitId"
        />
    </div>
</template>
