<script setup lang="ts">
import { Form, Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { ClipboardCheck, GalleryHorizontal, Pencil, Trash2 } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { formatTakenAt, scorePercent } from '@/lib/study';
import { dashboard } from '@/routes';
import { destroy, edit, flashcards, show, test } from '@/routes/sets';
import type { StudyCard, StudySet, TestAttempt } from '@/types';

const props = defineProps<{
    studySet: StudySet;
    cards: StudyCard[];
    testAttempts: TestAttempt[];
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'My sets', href: dashboard() },
        { title: props.studySet.title, href: show(props.studySet.id) },
    ],
});
</script>

<template>
    <Head :title="studySet.title" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-8 p-4 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                :title="studySet.title"
                :description="studySet.description ?? undefined"
            />
            <div class="flex items-center gap-2">
                <Button variant="outline" size="icon" as-child>
                    <Link :href="edit(studySet.id)" aria-label="Edit set">
                        <Pencil />
                    </Link>
                </Button>
                <Dialog>
                    <DialogTrigger as-child>
                        <Button
                            variant="outline"
                            size="icon"
                            aria-label="Delete set"
                        >
                            <Trash2 />
                        </Button>
                    </DialogTrigger>
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>Delete this set?</DialogTitle>
                            <DialogDescription>
                                This deletes "{{ studySet.title }}", its
                                {{ cards.length }} cards, and its test scores.
                                You can't undo this.
                            </DialogDescription>
                        </DialogHeader>
                        <Form
                            v-bind="destroy.form(studySet.id)"
                            v-slot="{ processing }"
                        >
                            <DialogFooter class="gap-2">
                                <DialogClose as-child>
                                    <Button type="button" variant="secondary">
                                        Cancel
                                    </Button>
                                </DialogClose>
                                <Button
                                    type="submit"
                                    variant="destructive"
                                    :disabled="processing"
                                >
                                    Delete set
                                </Button>
                            </DialogFooter>
                        </Form>
                    </DialogContent>
                </Dialog>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <Link
                :href="flashcards(studySet.id)"
                class="flex items-center gap-4 rounded-xl border bg-card p-5 shadow-xs transition hover:border-primary/40 hover:shadow-md"
            >
                <GalleryHorizontal class="size-8 text-primary" />
                <div>
                    <p class="font-semibold">Flashcards</p>
                    <p class="text-sm text-muted-foreground">
                        Flip through the cards one at a time.
                    </p>
                </div>
            </Link>
            <Link
                :href="test(studySet.id)"
                class="flex items-center gap-4 rounded-xl border bg-card p-5 shadow-xs transition hover:border-primary/40 hover:shadow-md"
            >
                <ClipboardCheck class="size-8 text-primary" />
                <div>
                    <p class="font-semibold">Practice test</p>
                    <p class="text-sm text-muted-foreground">
                        Multiple choice. Take it as many times as you like.
                    </p>
                </div>
            </Link>
        </div>

        <section v-if="testAttempts.length" class="grid gap-3">
            <h2 class="text-lg font-semibold">Recent test scores</h2>
            <ul class="divide-y rounded-xl border bg-card">
                <li
                    v-for="attempt in testAttempts"
                    :key="attempt.id"
                    class="flex items-center justify-between px-4 py-3 text-sm"
                >
                    <span class="text-muted-foreground">
                        {{ formatTakenAt(attempt) }}
                    </span>
                    <span class="font-medium">
                        {{ attempt.correct_count }} /
                        {{ attempt.question_count }}
                        ({{ scorePercent(attempt) }}%)
                    </span>
                </li>
            </ul>
        </section>

        <section class="grid gap-3">
            <h2 class="text-lg font-semibold">
                Terms in this set ({{ cards.length }})
            </h2>
            <ul class="grid gap-2">
                <li
                    v-for="card in cards"
                    :key="card.id"
                    class="grid gap-2 rounded-xl border bg-card p-4 md:grid-cols-[1fr_2fr] md:gap-6"
                >
                    <span class="font-medium">{{ card.term }}</span>
                    <span class="text-muted-foreground">{{
                        card.definition
                    }}</span>
                </li>
            </ul>
        </section>
    </div>
</template>
