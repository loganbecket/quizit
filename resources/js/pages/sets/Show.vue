<script setup lang="ts">
import { Form, Head, Link, setLayoutProps } from '@inertiajs/vue3';
import {
    ChartLine,
    ClipboardCheck,
    GalleryHorizontal,
    Pencil,
    Trash2,
} from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import KnowledgeBadge from '@/components/KnowledgeBadge.vue';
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
import { scorePercent } from '@/lib/study';
import { destroy, edit, flashcards, results, test } from '@/routes/sets';
import type { StudyCard, StudySet, TestAttempt } from '@/types';
import { setCrumbs } from '@/lib/breadcrumbs';
import { show as showCourse } from '@/routes/courses';

const props = defineProps<{
    studySet: StudySet;
    cards: StudyCard[];
    vocabulary: StudyCard[];
    testCount: number;
    lastScore: TestAttempt | null;
}>();

setLayoutProps({
    breadcrumbs: setCrumbs(props.studySet),
});
</script>

<template>
    <Head :title="studySet.title" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-8 p-4 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="grid gap-2">
                <Link
                    v-if="studySet.course"
                    :href="showCourse(studySet.course.id)"
                    class="text-sm text-muted-foreground hover:text-foreground"
                >
                    {{ studySet.course.name
                    }}<template v-if="studySet.unit">
                        · {{ studySet.unit.name }}</template
                    >
                </Link>
                <Heading
                    :title="studySet.title"
                    :description="studySet.description ?? undefined"
                />
            </div>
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

        <div class="grid gap-4 sm:grid-cols-3">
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
                        Mixed question types. Take it as often as you like.
                    </p>
                </div>
            </Link>
            <Link
                :href="results(studySet.id)"
                class="flex items-center gap-4 rounded-xl border bg-card p-5 shadow-xs transition hover:border-primary/40 hover:shadow-md"
            >
                <ChartLine class="size-8 text-primary" />
                <div>
                    <p class="font-semibold">Results</p>
                    <p class="text-sm text-muted-foreground">
                        <template v-if="lastScore">
                            {{ testCount }}
                            {{ testCount === 1 ? 'test' : 'tests' }}, last score
                            {{ scorePercent(lastScore) }}%.
                        </template>
                        <template v-else>No tests taken yet.</template>
                    </p>
                </div>
            </Link>
        </div>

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
                    <span class="flex flex-col items-start gap-1">
                        <span class="font-medium">{{ card.term }}</span>
                        <KnowledgeBadge v-if="card.level" :level="card.level" />
                    </span>
                    <span class="text-muted-foreground">{{
                        card.definition
                    }}</span>
                </li>
            </ul>
        </section>

        <section v-if="vocabulary.length" class="grid gap-3">
            <div>
                <h2 class="text-lg font-semibold">
                    Vocabulary from {{ studySet.course?.name }} ({{
                        vocabulary.length
                    }})
                </h2>
                <p class="text-sm text-muted-foreground">
                    Flashcards and tests for this set include these words. Edit
                    the set to change which words it includes.
                </p>
            </div>
            <ul class="grid gap-2">
                <li
                    v-for="word in vocabulary"
                    :key="word.id"
                    class="grid gap-2 rounded-xl border bg-card p-4 md:grid-cols-[1fr_2fr] md:gap-6"
                >
                    <span class="flex flex-col items-start gap-1">
                        <span class="font-medium">{{ word.term }}</span>
                        <KnowledgeBadge v-if="word.level" :level="word.level" />
                    </span>
                    <span class="text-muted-foreground">{{
                        word.definition
                    }}</span>
                </li>
            </ul>
        </section>
    </div>
</template>
