<script setup lang="ts">
import { Head, Link, setLayoutProps, useForm } from '@inertiajs/vue3';
import {
    ClipboardCheck,
    GalleryHorizontal,
    Gamepad2,
    GraduationCap,
    Save,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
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
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { libraryCrumb } from '@/lib/breadcrumbs';
import { store as storeTest } from '@/routes/course-tests';
import { show as showCourse } from '@/routes/courses';
import {
    flashcards,
    games,
    index,
    learn,
    recent,
    test,
} from '@/routes/vocabulary';
import type { KnowledgeLevel, NamedRef } from '@/types';

type RecentWord = {
    id: number;
    term: string;
    definition: string;
    date: string | null;
    memo: string | null;
    level: KnowledgeLevel;
    starred: boolean;
};

const props = defineProps<{
    course: NamedRef;
    recentCount: number;
    words: RecentWord[];
}>();

setLayoutProps({
    breadcrumbs: [
        libraryCrumb,
        { title: props.course.name, href: showCourse(props.course.id) },
        { title: 'Vocabulary', href: index(props.course.id) },
        { title: `Last ${props.recentCount}`, href: recent(props.course.id) },
    ],
});

// Stars change on this page without a reload, so they live here, by word id.
const starred = ref<Record<number, boolean>>(
    Object.fromEntries(props.words.map((word) => [word.id, word.starred])),
);
const levels = ref<Record<number, KnowledgeLevel>>(
    Object.fromEntries(props.words.map((word) => [word.id, word.level])),
);

// The study pages take the words as "?items=v1,v2".
const itemsQuery = computed(() => ({
    query: { items: props.words.map((word) => `v${word.id}`).join(',') },
}));
const canQuiz = computed(() => props.words.length >= 2);

const tiles = computed(() => [
    {
        title: 'Practice test',
        description: 'Choose the question types, then test yourself.',
        icon: ClipboardCheck,
        href: test.url(props.course.id, itemsQuery.value),
        enabled: canQuiz.value,
    },
    {
        title: 'Flashcards',
        description: 'Flip through the words one at a time.',
        icon: GalleryHorizontal,
        href: flashcards.url(props.course.id, itemsQuery.value),
        enabled: props.words.length > 0,
    },
    {
        title: 'Learn',
        description: 'Short rounds until you know each word.',
        icon: GraduationCap,
        href: learn.url(props.course.id, itemsQuery.value),
        enabled: canQuiz.value,
    },
    {
        title: 'Games',
        description: 'Match, falling words, asteroids, and a blitz.',
        icon: Gamepad2,
        href: games.url(props.course.id, itemsQuery.value),
        enabled: canQuiz.value,
    },
]);

const formatDate = (date: string) =>
    new Date(`${date}T00:00:00`).toLocaleDateString(undefined, {
        month: 'short',
        day: 'numeric',
    });

// Saving the words as a course test keeps them together for later.
const saveDialogOpen = ref(false);
const saveForm = useForm({ name: '' });

function openSaveDialog(): void {
    saveForm.reset();
    saveForm.clearErrors();
    saveForm.name = `Words from ${new Date().toLocaleDateString(undefined, {
        month: 'long',
        day: 'numeric',
    })}`;
    saveDialogOpen.value = true;
}

function saveTest(): void {
    saveForm
        .transform((data) => ({
            name: data.name,
            selection: {
                all: false,
                units: [],
                sets: [],
                vocabulary_units: [],
                vocabulary_without_unit: false,
                memos: [],
                words: props.words.map((word) => word.id),
            },
        }))
        .submit(storeTest(props.course.id), {
            onSuccess: () => {
                saveDialogOpen.value = false;
            },
        });
}
</script>

<template>
    <Head :title="`Last ${recentCount}: ${course.name}`" />

    <div class="mx-auto flex w-full max-w-4xl flex-col gap-8 p-4 md:p-6">
        <div
            class="flat-panel mb-8 flex flex-wrap items-start justify-between gap-4"
        >
            <Heading
                class="mb-0!"
                :title="`Last ${recentCount} words`"
                :description="
                    words.length < recentCount
                        ? `The ${words.length} words in ${course.name}, newest first.`
                        : `The ${recentCount} newest words in ${course.name}, newest first.`
                "
            />
            <Button v-if="canQuiz" variant="outline" @click="openSaveDialog">
                <Save />
                Save as a course test
            </Button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <component
                :is="tile.enabled ? Link : 'div'"
                v-for="tile in tiles"
                :key="tile.title"
                :href="tile.enabled ? tile.href : undefined"
                class="flex items-center gap-4 rounded-xl border bg-card p-5 shadow-xs transition"
                :class="
                    tile.enabled
                        ? 'hover:border-primary/40 hover:shadow-md'
                        : 'opacity-50'
                "
            >
                <component :is="tile.icon" class="size-8 text-primary" />
                <div>
                    <p class="font-semibold">{{ tile.title }}</p>
                    <p class="text-sm text-muted-foreground">
                        {{ tile.description }}
                    </p>
                </div>
            </component>
        </div>

        <section class="grid gap-3">
            <h2 class="flat-panel text-lg font-semibold">
                Words ({{ words.length }})
            </h2>
            <p
                v-if="words.length === 0"
                class="rounded-xl border border-dashed bg-background p-8 text-center text-muted-foreground"
            >
                No words yet. Add some on the vocabulary page.
            </p>
            <ul class="grid gap-2">
                <li
                    v-for="word in words"
                    :key="word.id"
                    class="grid grid-cols-[1fr_auto] gap-2 rounded-xl border bg-card p-4 md:grid-cols-[1fr_2fr_auto] md:gap-6"
                >
                    <span class="flex flex-col items-start gap-1">
                        <span class="font-medium">{{ word.term }}</span>
                        <KnowledgeBadge
                            v-model:level="levels[word.id]"
                            :item="`v${word.id}`"
                        />
                    </span>
                    <span class="text-muted-foreground max-md:col-start-1">
                        {{ word.definition }}
                        <span
                            v-if="word.memo || word.date"
                            class="mt-1 block text-xs"
                        >
                            <template v-if="word.date">{{
                                formatDate(word.date)
                            }}</template>
                            <template v-if="word.date && word.memo">
                                ·
                            </template>
                            <template v-if="word.memo">{{
                                word.memo
                            }}</template>
                        </span>
                    </span>
                    <StarButton
                        v-model="starred[word.id]"
                        :item="`v${word.id}`"
                        class="-my-1 max-md:col-start-2 max-md:row-start-1"
                    />
                </li>
            </ul>
        </section>

        <Dialog v-model:open="saveDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Save as a course test</DialogTitle>
                    <DialogDescription>
                        The test keeps these {{ words.length }} words, even
                        after newer words are added. Find it on the course page.
                    </DialogDescription>
                </DialogHeader>
                <form class="grid gap-4" @submit.prevent="saveTest">
                    <div class="grid gap-2">
                        <Label for="recent-test-name">Name</Label>
                        <Input
                            id="recent-test-name"
                            v-model="saveForm.name"
                            required
                            maxlength="255"
                        />
                        <InputError :message="saveForm.errors.name" />
                    </div>
                    <DialogFooter class="gap-2">
                        <DialogClose as-child>
                            <Button type="button" variant="secondary">
                                Cancel
                            </Button>
                        </DialogClose>
                        <Button type="submit" :disabled="saveForm.processing">
                            Save test
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
