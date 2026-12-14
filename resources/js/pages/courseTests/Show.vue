<script setup lang="ts">
import { Form, Head, Link, setLayoutProps } from '@inertiajs/vue3';
import {
    ClipboardCheck,
    GalleryHorizontal,
    Gamepad2,
    GraduationCap,
    Pencil,
    Trash2,
} from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import ResultsDashboard from '@/components/ResultsDashboard.vue';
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
import { deckCrumbs } from '@/lib/breadcrumbs';
import { destroy, edit } from '@/routes/course-tests';
import type {
    CardToReview,
    DeckInfo,
    KindAccuracy,
    ResultAttempt,
    ResultStats,
} from '@/types';

const props = defineProps<{
    deck: DeckInfo;
    courseTest: {
        id: number;
        name: string;
        course_id: number;
        summary: string[];
        term_count: number;
    };
    attempts: ResultAttempt[];
    stats: ResultStats;
    byKind: KindAccuracy[];
    cardsToReview: CardToReview[];
}>();

setLayoutProps({
    breadcrumbs: deckCrumbs(props.deck),
});
</script>

<template>
    <Head :title="courseTest.name" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-8 p-4 md:p-6">
        <div
            class="flat-panel flex flex-wrap items-start justify-between gap-4"
        >
            <div class="grid gap-3">
                <Heading
                    :title="courseTest.name"
                    :description="`${courseTest.term_count} ${courseTest.term_count === 1 ? 'term' : 'terms'} from:`"
                />
                <ul class="-mt-6 flex flex-wrap gap-2">
                    <li
                        v-for="part in courseTest.summary"
                        :key="part"
                        class="rounded-full border bg-muted/50 px-3 py-1 text-sm"
                    >
                        {{ part }}
                    </li>
                    <li
                        v-if="courseTest.summary.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        Nothing. Edit the test to choose what it covers.
                    </li>
                </ul>
            </div>
            <div class="flex items-center gap-2">
                <Button v-if="courseTest.term_count >= 2" as-child>
                    <Link :href="deck.urls.test">
                        <ClipboardCheck />
                        Take test
                    </Link>
                </Button>
                <Button
                    v-if="courseTest.term_count >= 2"
                    variant="outline"
                    as-child
                >
                    <Link :href="deck.urls.learn">
                        <GraduationCap />
                        Learn
                    </Link>
                </Button>
                <Button
                    v-if="courseTest.term_count >= 2"
                    variant="outline"
                    as-child
                >
                    <Link :href="deck.urls.games">
                        <Gamepad2 />
                        Games
                    </Link>
                </Button>
                <Button v-if="courseTest.term_count" variant="outline" as-child>
                    <Link :href="deck.urls.flashcards">
                        <GalleryHorizontal />
                        Flashcards
                    </Link>
                </Button>
                <Button variant="outline" size="icon" as-child>
                    <Link :href="edit(courseTest.id)" aria-label="Edit test">
                        <Pencil />
                    </Link>
                </Button>
                <Dialog>
                    <DialogTrigger as-child>
                        <Button
                            variant="outline"
                            size="icon"
                            aria-label="Delete test"
                        >
                            <Trash2 />
                        </Button>
                    </DialogTrigger>
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>Delete this test?</DialogTitle>
                            <DialogDescription>
                                This deletes "{{ courseTest.name }}" and its
                                scores. The sets and vocabulary that it uses
                                stay.
                            </DialogDescription>
                        </DialogHeader>
                        <Form
                            v-bind="destroy.form(courseTest.id)"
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
                                    Delete test
                                </Button>
                            </DialogFooter>
                        </Form>
                    </DialogContent>
                </Dialog>
            </div>
        </div>

        <ResultsDashboard
            :attempts="attempts"
            :stats="stats"
            :by-kind="byKind"
            :cards-to-review="cardsToReview"
        />
    </div>
</template>
