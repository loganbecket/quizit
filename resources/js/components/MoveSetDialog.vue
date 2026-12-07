<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { FolderInput } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { update } from '@/routes/sets/placement';
import type { CourseOption, StudySetSummary } from '@/types';

/**
 * Moves a set that is not in a course into a course, and optionally into one of its units.
 */
const props = defineProps<{
    studySet: StudySetSummary;
    courses: CourseOption[];
}>();

const open = ref(false);

const form = useForm({
    course_id: null as number | null,
    unit_id: null as number | null,
});

const units = computed(
    () => props.courses.find((c) => c.id === form.course_id)?.units ?? [],
);

watch(open, (isOpen) => {
    if (isOpen) {
        form.course_id = props.courses[0]?.id ?? null;
        form.unit_id = null;
        form.clearErrors();
    }
});

watch(
    () => form.course_id,
    () => {
        form.unit_id = null;
    },
);

function submit(): void {
    form.submit(update(props.studySet.id), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    });
}

const selectClass =
    'border-input dark:bg-input/30 h-9 w-full rounded-md border bg-transparent px-3 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm';
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <Button
                variant="ghost"
                size="icon"
                class="size-8"
                :aria-label="`Move ${studySet.title} to a course`"
                title="Move to a course"
            >
                <FolderInput />
            </Button>
        </DialogTrigger>
        <DialogContent>
            <form class="grid gap-4" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>Move to a course</DialogTitle>
                    <DialogDescription>
                        Choose where "{{ studySet.title }}" goes.
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label :for="`move-course-${studySet.id}`">Course</Label>
                    <select
                        :id="`move-course-${studySet.id}`"
                        v-model="form.course_id"
                        :class="selectClass"
                    >
                        <option
                            v-for="course in courses"
                            :key="course.id"
                            :value="course.id"
                        >
                            {{ course.name }}
                        </option>
                    </select>
                    <InputError :message="form.errors.course_id" />
                </div>

                <div class="grid gap-2">
                    <Label :for="`move-unit-${studySet.id}`">Unit</Label>
                    <select
                        :id="`move-unit-${studySet.id}`"
                        v-model="form.unit_id"
                        :class="selectClass"
                    >
                        <option :value="null">No unit</option>
                        <option
                            v-for="unit in units"
                            :key="unit.id"
                            :value="unit.id"
                        >
                            {{ unit.name }}
                        </option>
                    </select>
                    <InputError :message="form.errors.unit_id" />
                </div>

                <DialogFooter>
                    <Button
                        type="submit"
                        :disabled="form.processing || form.course_id === null"
                    >
                        Move set
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
