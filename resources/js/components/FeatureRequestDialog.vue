<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Send } from '@lucide/vue';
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
import { Label } from '@/components/ui/label';
import { store } from '@/routes/requests';

/**
 * A form for emailing a feature request without leaving the page. The trigger goes in the slot.
 */
const open = ref(false);

const form = useForm({
    request: '',
    page: '',
});

watch(open, (isOpen) => {
    if (isOpen) {
        form.clearErrors();
    }
});

function submit(): void {
    form.page = window.location.href;
    form.submit(store(), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            form.reset();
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
                    <DialogTitle>Request a feature</DialogTitle>
                    <DialogDescription>
                        Is there something that you wish Quizit could do?
                        Describe it here, and it goes straight to Logan by
                        email.
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="feature-request"
                        >What would you like Quizit to do?</Label
                    >
                    <textarea
                        id="feature-request"
                        v-model="form.request"
                        rows="6"
                        maxlength="5000"
                        required
                        placeholder="For example, it would be really good to be able to…"
                        class="w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30"
                    />
                    <InputError :message="form.errors.request" />
                </div>

                <DialogFooter>
                    <Button type="submit" :disabled="form.processing">
                        <Send />
                        Send request
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
