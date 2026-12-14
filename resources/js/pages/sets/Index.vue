<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { BookOpen, FolderPlus, Layers, Plus } from '@lucide/vue';
import CourseDialog from '@/components/CourseDialog.vue';
import Heading from '@/components/Heading.vue';
import KnowledgeBar from '@/components/KnowledgeBar.vue';
import MoveSetDialog from '@/components/MoveSetDialog.vue';
import SetCard from '@/components/SetCard.vue';
import StreakCard from '@/components/StreakCard.vue';
import UserAvatar from '@/components/UserAvatar.vue';
import { Button } from '@/components/ui/button';
import { libraryCrumb } from '@/lib/breadcrumbs';
import { edit as editAvatar } from '@/routes/avatar';
import { show as showCourse } from '@/routes/courses';
import { create } from '@/routes/sets';
import type { CourseSummary, StudySetSummary } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [libraryCrumb],
    },
});

defineProps<{
    courses: CourseSummary[];
    studySets: StudySetSummary[];
    // The hours in which the student studied, for the streak.
    studyHours: string[];
}>();

const page = usePage();

function plural(count: number, word: string): string {
    return `${count} ${word}${count === 1 ? '' : 's'}`;
}
</script>

<template>
    <Head title="Library" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-8 p-4 md:p-6">
        <div
            class="flat-panel mb-8 flex flex-wrap items-center justify-between gap-4"
        >
            <div class="flex items-center gap-4">
                <Link
                    :href="editAvatar()"
                    class="shrink-0 rounded-full transition outline-none hover:scale-105 focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    title="Change your avatar"
                >
                    <UserAvatar
                        :avatar="page.props.auth.user.avatar"
                        view="head"
                        alt="Change your avatar"
                        class="size-14 overflow-hidden rounded-full"
                    />
                </Link>
                <Heading
                    class="mb-0!"
                    title="Library"
                    description="Your courses and sets. Pick a set to study it."
                />
            </div>
            <div class="flex flex-wrap gap-2">
                <CourseDialog>
                    <Button variant="outline">
                        <FolderPlus />
                        New course
                    </Button>
                </CourseDialog>
                <Button as-child>
                    <Link :href="create()">
                        <Plus />
                        New set
                    </Link>
                </Button>
            </div>
        </div>

        <StreakCard
            v-if="courses.length || studySets.length"
            :study-hours="studyHours"
        />

        <div
            v-if="courses.length === 0 && studySets.length === 0"
            class="flex flex-col items-center gap-4 rounded-xl border border-dashed bg-background p-12 text-center"
        >
            <Layers class="size-10 text-muted-foreground" />
            <div>
                <p class="font-medium">Your library is empty.</p>
                <p class="text-sm text-muted-foreground">
                    Create a course to organize your sets into units, or start
                    with a set.
                </p>
            </div>
            <Button as-child>
                <Link :href="create()">Create your first set</Link>
            </Button>
        </div>

        <section v-if="courses.length" class="grid gap-3">
            <h2 class="flat-panel text-lg font-semibold">Courses</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <Link
                    v-for="course in courses"
                    :key="course.id"
                    :href="showCourse(course.id)"
                    class="flex flex-col gap-3 rounded-xl border bg-card p-5 shadow-xs transition hover:border-primary/40 hover:shadow-md"
                >
                    <div class="flex items-start gap-3">
                        <BookOpen class="mt-0.5 size-5 shrink-0 text-primary" />
                        <h3 class="line-clamp-2 font-semibold">
                            {{ course.name }}
                        </h3>
                    </div>
                    <p
                        v-if="course.description"
                        class="line-clamp-2 text-sm text-muted-foreground"
                    >
                        {{ course.description }}
                    </p>
                    <KnowledgeBar
                        v-if="course.progress"
                        class="mt-auto"
                        :counts="course.progress"
                    />
                    <p
                        class="text-sm text-muted-foreground"
                        :class="course.progress ? '' : 'mt-auto'"
                    >
                        {{ plural(course.units_count, 'unit') }} ·
                        {{ plural(course.sets_count, 'set') }}
                    </p>
                </Link>
            </div>
        </section>

        <section v-if="studySets.length" class="grid gap-3">
            <div v-if="courses.length" class="flat-panel">
                <h2 class="text-lg font-semibold">Sets not in a course</h2>
                <p class="text-sm text-muted-foreground">
                    Use the folder button on a set to move it into a course.
                </p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <SetCard
                    v-for="studySet in studySets"
                    :key="studySet.id"
                    :study-set="studySet"
                >
                    <template v-if="courses.length" #actions>
                        <MoveSetDialog
                            :study-set="studySet"
                            :courses="courses"
                        />
                    </template>
                </SetCard>
            </div>
        </section>
    </div>
</template>
