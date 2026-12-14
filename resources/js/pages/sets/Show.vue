<script setup lang="ts">
import { Form, Head, Link, setLayoutProps } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import {
    ChartLine,
    ClipboardCheck,
    GalleryHorizontal,
    Gamepad2,
    GraduationCap,
    Pencil,
    Star,
    Trash2,
} from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import KnowledgeBadge from '@/components/KnowledgeBadge.vue';
import StarButton from '@/components/StarButton.vue';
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
import {
    destroy,
    edit,
    flashcards,
    games,
    learn,
    results,
    test,
} from '@/routes/sets';
import type { KnowledgeLevel, StudyCard, StudySet, TestAttempt } from '@/types';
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

// Stars change on this page without a reload, so they live here, by deck key.
const starred = ref<Record<string, boolean>>({});
// Levels can be set by hand on this page, so they live here too, by deck key.
const levels = ref<Record<string, KnowledgeLevel>>({});
const starredCount = computed(
    () => Object.values(starred.value).filter(Boolean).length,
);
const starredQuery = { query: { starred: 1 } };

watch(
    () => [props.cards, props.vocabulary],
    () => {
        starred.value = Object.fromEntries([
            ...props.cards.map((card) => [`c${card.id}`, !!card.starred]),
            ...props.vocabulary.map((word) => [`v${word.id}`, !!word.starred]),
        ]);
        levels.value = Object.fromEntries([
            ...props.cards.map((card) => [`c${card.id}`, card.level ?? 'new']),
            ...props.vocabulary.map((word) => [
                `v${word.id}`,
                word.level ?? 'new',
            ]),
        ]);
    },
    { immediate: true },
);
</script>

<template>
    <Head :title="studySet.title" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-8 p-4 md:p-6">
        <div
            class="flat-panel mb-8 flex flex-wrap items-start justify-between gap-4"
        >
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
                    class="mb-0!"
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

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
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
                :href="learn(studySet.id)"
                class="flex items-center gap-4 rounded-xl border bg-card p-5 shadow-xs transition hover:border-primary/40 hover:shadow-md"
            >
                <GraduationCap class="size-8 text-primary" />
                <div>
                    <p class="font-semibold">Learn</p>
                    <p class="text-sm text-muted-foreground">
                        Short rounds on what you know least.
                    </p>
                </div>
            </Link>
            <Link
                :href="games(studySet.id)"
                class="flex items-center gap-4 rounded-xl border bg-card p-5 shadow-xs transition hover:border-primary/40 hover:shadow-md"
            >
                <Gamepad2 class="size-8 text-primary" />
                <div>
                    <p class="font-semibold">Games</p>
                    <p class="text-sm text-muted-foreground">
                        Match, falling words, asteroids, and a blitz.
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
            <div
                class="flat-panel flex flex-wrap items-baseline justify-between gap-2"
            >
                <h2 class="text-lg font-semibold">
                    Terms in this set ({{ cards.length }})
                </h2>
                <p
                    v-if="starredCount"
                    class="flex items-center gap-2 text-sm text-muted-foreground"
                >
                    <Star class="size-4 fill-amber-400 text-amber-500" />
                    {{ starredCount }} starred:
                    <Link
                        :href="flashcards.url(studySet.id, starredQuery)"
                        class="font-medium text-primary underline-offset-4 hover:underline"
                        >Flashcards</Link
                    >
                    <Link
                        v-if="starredCount >= 2"
                        :href="test.url(studySet.id, starredQuery)"
                        class="font-medium text-primary underline-offset-4 hover:underline"
                        >Test</Link
                    >
                </p>
            </div>
            <ul class="grid gap-2">
                <li
                    v-for="card in cards"
                    :key="card.id"
                    class="grid grid-cols-[1fr_auto] gap-2 rounded-xl border bg-card p-4 md:grid-cols-[1fr_2fr_auto] md:gap-6"
                >
                    <span class="flex flex-col items-start gap-1">
                        <span class="font-medium">{{ card.term }}</span>
                        <KnowledgeBadge
                            v-model:level="levels[`c${card.id}`]"
                            :item="`c${card.id}`"
                        />
                    </span>
                    <span class="text-muted-foreground max-md:col-start-1">{{
                        card.definition
                    }}</span>
                    <StarButton
                        v-model="starred[`c${card.id}`]"
                        :item="`c${card.id}`"
                        class="-my-1 max-md:col-start-2 max-md:row-start-1"
                    />
                </li>
            </ul>
        </section>

        <section v-if="vocabulary.length" class="grid gap-3">
            <div class="flat-panel">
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
                    class="grid grid-cols-[1fr_auto] gap-2 rounded-xl border bg-card p-4 md:grid-cols-[1fr_2fr_auto] md:gap-6"
                >
                    <span class="flex flex-col items-start gap-1">
                        <span class="font-medium">{{ word.term }}</span>
                        <KnowledgeBadge
                            v-model:level="levels[`v${word.id}`]"
                            :item="`v${word.id}`"
                        />
                    </span>
                    <span class="text-muted-foreground max-md:col-start-1">{{
                        word.definition
                    }}</span>
                    <StarButton
                        v-model="starred[`v${word.id}`]"
                        :item="`v${word.id}`"
                        class="-my-1 max-md:col-start-2 max-md:row-start-1"
                    />
                </li>
            </ul>
        </section>
    </div>
</template>
