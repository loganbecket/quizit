<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store, update } from '@/routes/courses';
import type { CourseDetail } from '@/types';

/**
 * Creates a course, or edits one when `course` is given. The trigger button goes in the slot.
 */
const props = defineProps<{
    course?: CourseDetail;
}>();

const open = ref(false);

const form = useForm({
    name: props.course?.name ?? '',
    description: props.course?.description ?? '',
});

watch(open, (isOpen) => {
    if (isOpen) {
        form.name = props.course?.name ?? '';
        form.description = props.course?.description ?? '';
        form.clearErrors();
    }
});

function submit(): void {
    form.submit(props.course ? update(props.course.id) : store(), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <slot />
        </DialogTrigger>
        <DialogContent>
            <form class="grid gap-4" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>{{
                        course ? 'Edit course' : 'New course'
                    }}</DialogTitle>
                    <DialogDescription>
                        A course holds units, and each unit holds sets.
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="course-name">Name</Label>
                    <Input
                        id="course-name"
                        v-model="form.name"
                        placeholder="For example, Latin I"
                        required
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="course-description"
                        >Description (optional)</Label
                    >
                    <Input
                        id="course-description"
                        v-model="form.description"
                        placeholder="For example, Mrs. Smith, fall semester"
                    />
                    <InputError :message="form.errors.description" />
                </div>

                <DialogFooter>
                    <Button type="submit" :disabled="form.processing">
                        {{ course ? 'Save course' : 'Create course' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
