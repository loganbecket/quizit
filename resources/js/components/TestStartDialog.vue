<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ClipboardCheck } from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import TestContentPicker from '@/components/TestContentPicker.vue';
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
import { countTerms, emptySelection } from '@/lib/testSelection';
import type { PickerData } from '@/lib/testSelection';
import { start } from '@/routes/course-tests';

/**
 * Picks parts of a course, such as some sets and some memo groups of vocabulary, and starts
 * a test on them. The trigger button goes in the slot. The picks stay while the page is open.
 */
const props = defineProps<{
    data: PickerData;
}>();

const open = ref(false);
const form = useForm({ selection: emptySelection() });
const counts = computed(() => countTerms(props.data, form.selection));

function plural(count: number, word: string): string {
    return `${count} ${word}${count === 1 ? '' : 's'}`;
}

function submit(): void {
    form.post(start(props.data.course.id).url);
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <slot />
        </DialogTrigger>
        <DialogContent class="flex max-h-[90vh] flex-col sm:max-w-2xl">
            <DialogHeader>
                <DialogTitle>Take a test</DialogTitle>
                <DialogDescription>
                    Pick what the test covers. You can mix sets and vocabulary.
                </DialogDescription>
            </DialogHeader>

            <TestContentPicker
                v-model:selection="form.selection"
                :data="data"
                class="min-h-0 overflow-y-auto rounded-xl border p-3"
            />

            <InputError :message="form.errors.selection" />

            <DialogFooter class="items-center gap-3 sm:justify-between">
                <p class="text-sm">
                    <span class="font-semibold">{{
                        plural(counts.total, 'term')
                    }}</span>
                    <span v-if="counts.total" class="text-muted-foreground">
                        · {{ plural(counts.sets, 'set') }},
                        {{ plural(counts.words, 'vocabulary word') }}
                    </span>
                </p>
                <Button
                    :disabled="form.processing || counts.total < 2"
                    @click="submit"
                >
                    <ClipboardCheck />
                    Start test
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
