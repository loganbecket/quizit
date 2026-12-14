<script setup lang="ts">
import {
    Form,
    Head,
    Link,
    router,
    setLayoutProps,
    useForm,
} from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    BookA,
    Check,
    ClipboardCheck,
    ClipboardList,
    FolderInput,
    Pencil,
    Plus,
    Trash2,
    X,
} from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import CourseDialog from '@/components/CourseDialog.vue';
import Heading from '@/components/Heading.vue';
import KnowledgeBar from '@/components/KnowledgeBar.vue';
import InputError from '@/components/InputError.vue';
import SetCard from '@/components/SetCard.vue';
import TestStartDialog from '@/components/TestStartDialog.vue';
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
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { libraryCrumb } from '@/lib/breadcrumbs';
import type { PickerData } from '@/lib/testSelection';
import { destroy, show } from '@/routes/courses';
import { create as createTest, show as showTest } from '@/routes/course-tests';
import { index as vocabularyIndex } from '@/routes/vocabulary';
import { scorePercent } from '@/lib/study';
import { create as createSet } from '@/routes/sets';
import { update as updatePlacement } from '@/routes/sets/placement';
import {
    destroy as destroyUnit,
    move as moveUnit,
    store as storeUnit,
    update as updateUnit,
} from '@/routes/units';
import type {
    CourseDetail,
    CourseTestSummary,
    KnowledgeCounts,
    StudySetSummary,
    UnitWithSets,
} from '@/types';

const props = defineProps<{
    course: CourseDetail;
    units: UnitWithSets[];
    setsWithoutUnit: StudySetSummary[];
    vocabularyCount: number;
    tests: CourseTestSummary[];
    progress: KnowledgeCounts;
    testPicker: PickerData;
}>();

const progressTotal = computed(() =>
    Object.values(props.progress).reduce((sum, count) => sum + count, 0),
);

setLayoutProps({
    breadcrumbs: [
        libraryCrumb,
        { title: props.course.name, href: show(props.course.id) },
    ],
});

const newUnit = useForm({ name: '' });
const editingUnitId = ref<number | null>(null);
const editingName = ref('');
const renameError = ref<string | undefined>();

function addUnit(): void {
    newUnit.submit(storeUnit(props.course.id), {
        preserveScroll: true,
        onSuccess: () => newUnit.reset(),
    });
}

async function startRename(unit: UnitWithSets): Promise<void> {
    editingUnitId.value = unit.id;
    editingName.value = unit.name;
    renameError.value = undefined;
    await nextTick();
    document.getElementById(`unit-name-${unit.id}`)?.focus();
}

function saveRename(unit: UnitWithSets): void {
    router.patch(
        updateUnit(unit.id).url,
        { name: editingName.value },
        {
            preserveScroll: true,
            onSuccess: () => {
                editingUnitId.value = null;
            },
            onError: (errors) => {
                renameError.value = errors.name;
            },
        },
    );
}

function move(unit: UnitWithSets, direction: 'up' | 'down'): void {
    router.patch(
        moveUnit(unit.id).url,
        { direction },
        { preserveScroll: true },
    );
}

type Dragged = { set: StudySetSummary; fromUnitId: number | null };

const dragged = ref<Dragged | null>(null);
const dropTarget = ref<number | 'none' | null>(null);
const showNoUnit = computed(
    () => props.setsWithoutUnit.length > 0 || dragged.value !== null,
);

function moveSet(set: StudySetSummary, unitId: number | null): void {
    router.patch(
        updatePlacement(set.id).url,
        { course_id: props.course.id, unit_id: unitId },
        { preserveScroll: true },
    );
}

function startDrag(
    event: DragEvent,
    set: StudySetSummary,
    fromUnitId: number | null,
): void {
    dragged.value = { set, fromUnitId };

    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', set.title);
    }
}

function endDrag(): void {
    dragged.value = null;
    dropTarget.value = null;
}

function dragOver(event: DragEvent, unitId: number | null): void {
    if (dragged.value === null) {
        return;
    }

    event.preventDefault();

    if (event.dataTransfer) {
        event.dataTransfer.dropEffect = 'move';
    }

    dropTarget.value = unitId ?? 'none';
}

function dragLeave(event: DragEvent): void {
    const section = event.currentTarget as HTMLElement;

    if (!section.contains(event.relatedTarget as Node | null)) {
        dropTarget.value = null;
    }
}

function drop(unitId: number | null): void {
    const move = dragged.value;
    endDrag();

    if (move && move.fromUnitId !== unitId) {
        moveSet(move.set, unitId);
    }
}

function dropClass(unitId: number | null): string {
    if (dragged.value === null) {
        return '';
    }

    return dropTarget.value === (unitId ?? 'none')
        ? 'rounded-xl bg-primary/5 outline-2 outline-offset-8 outline-primary outline-dashed'
        : 'rounded-xl outline-2 outline-offset-8 outline-border outline-dashed';
}

function plural(count: number, word: string): string {
    return `${count} ${word}${count === 1 ? '' : 's'}`;
}
</script>

<template>
    <Head :title="course.name" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-8 p-4 md:p-6">
        <div
            class="flat-panel mb-8 flex flex-wrap items-start justify-between gap-4"
        >
            <Heading
                class="mb-0!"
                :title="course.name"
                :description="course.description ?? undefined"
            />
            <div class="flex items-center gap-2">
                <Button as-child>
                    <Link :href="createSet({ query: { course: course.id } })">
                        <Plus />
                        New set
                    </Link>
                </Button>
                <CourseDialog :course="course">
                    <Button
                        variant="outline"
                        size="icon"
                        aria-label="Edit course"
                    >
                        <Pencil />
                    </Button>
                </CourseDialog>
                <Dialog>
                    <DialogTrigger as-child>
                        <Button
                            variant="outline"
                            size="icon"
                            aria-label="Delete course"
                        >
                            <Trash2 />
                        </Button>
                    </DialogTrigger>
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>Delete this course?</DialogTitle>
                            <DialogDescription>
                                This deletes "{{ course.name }}" and its units.
                                Its sets stay in your library, outside any
                                course.
                            </DialogDescription>
                        </DialogHeader>
                        <Form
                            v-bind="destroy.form(course.id)"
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
                                    Delete course
                                </Button>
                            </DialogFooter>
                        </Form>
                    </DialogContent>
                </Dialog>
            </div>
        </div>

        <section
            v-if="progressTotal"
            class="grid gap-3 rounded-xl border bg-card p-5 shadow-xs"
        >
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="font-semibold">Progress</h2>
                <span class="text-sm text-muted-foreground">
                    {{ progress.known }} of {{ progressTotal }} terms known
                </span>
            </div>
            <KnowledgeBar :counts="progress" show-legend />
            <p class="text-xs text-muted-foreground">
                Counts the course's vocabulary and the cards in its sets. A term
                becomes known after several right answers in tests or learn
                mode.
            </p>
        </section>

        <div class="grid gap-4 md:grid-cols-2">
            <Link
                :href="vocabularyIndex(course.id)"
                class="flex items-start gap-4 rounded-xl border bg-card p-5 shadow-xs transition hover:border-primary/40 hover:shadow-md"
            >
                <BookA class="size-8 shrink-0 text-primary" />
                <div>
                    <p class="font-semibold">Vocabulary</p>
                    <p class="text-sm text-muted-foreground">
                        {{ plural(vocabularyCount, 'word') }}. Review them on
                        their own, or add them to sets and tests.
                    </p>
                </div>
            </Link>

            <div
                class="flex min-w-0 flex-col gap-3 rounded-xl border bg-card p-5"
            >
                <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                    <ClipboardList class="size-8 shrink-0 text-primary" />
                    <p class="flex-1 font-semibold">Tests</p>
                    <TestStartDialog
                        v-if="progressTotal >= 2"
                        :data="testPicker"
                    >
                        <Button size="sm" class="shrink-0">
                            <ClipboardCheck />
                            Take a test
                        </Button>
                    </TestStartDialog>
                    <Button
                        size="sm"
                        variant="outline"
                        class="shrink-0"
                        as-child
                    >
                        <Link :href="createTest(course.id)">
                            <Plus />
                            New test
                        </Link>
                    </Button>
                </div>
                <p
                    v-if="tests.length === 0"
                    class="text-sm text-muted-foreground"
                >
                    Build a test from any mix of units, sets, and vocabulary,
                    such as a unit test or a final exam.
                </p>
                <ul v-if="tests.length" class="grid grid-cols-1 gap-1">
                    <li v-for="courseTest in tests" :key="courseTest.id">
                        <Link
                            :href="showTest(courseTest.id)"
                            class="flex items-center justify-between gap-3 rounded-md px-2 py-1.5 text-sm hover:bg-muted"
                        >
                            <span class="block min-w-0 flex-1">
                                <span class="font-medium">{{
                                    courseTest.name
                                }}</span>
                                <span
                                    class="block truncate text-xs text-muted-foreground"
                                    >{{ courseTest.summary.join(', ') }}</span
                                >
                            </span>
                            <span
                                v-if="courseTest.last_score"
                                class="shrink-0 text-muted-foreground tabular-nums"
                                >{{
                                    scorePercent(courseTest.last_score)
                                }}%</span
                            >
                        </Link>
                    </li>
                </ul>
            </div>
        </div>

        <p
            v-if="units.length === 0 && setsWithoutUnit.length === 0"
            class="rounded-xl border border-dashed bg-background p-8 text-center text-muted-foreground"
        >
            This course is empty. Add a unit below, then add sets to it.
        </p>

        <p
            v-if="
                units.length &&
                (units.some((u) => u.sets.length) || setsWithoutUnit.length)
            "
            class="flat-panel -mt-4 text-sm text-muted-foreground"
        >
            Drag a set onto another unit to move it, or use the folder button on
            the set.
        </p>

        <section
            v-for="(unit, index) in units"
            :key="unit.id"
            class="grid gap-3 transition"
            :class="dropClass(unit.id)"
            @dragover="dragOver($event, unit.id)"
            @dragleave="dragLeave"
            @drop.prevent="drop(unit.id)"
        >
            <div
                class="flat-panel flex flex-wrap items-center justify-between gap-3"
            >
                <form
                    v-if="editingUnitId === unit.id"
                    class="flex flex-1 flex-wrap items-center gap-2"
                    @submit.prevent="saveRename(unit)"
                >
                    <Input
                        :id="`unit-name-${unit.id}`"
                        v-model="editingName"
                        class="max-w-sm"
                        aria-label="Unit name"
                        required
                        @keydown.esc="editingUnitId = null"
                    />
                    <Button type="submit" size="icon" aria-label="Save name">
                        <Check />
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        aria-label="Cancel"
                        @click="editingUnitId = null"
                    >
                        <X />
                    </Button>
                    <InputError class="w-full" :message="renameError" />
                </form>
                <div v-else>
                    <h2 class="text-lg font-semibold">{{ unit.name }}</h2>
                    <p class="text-sm text-muted-foreground">
                        {{ plural(unit.sets.length, 'set') }}
                    </p>
                </div>

                <div class="flex items-center gap-1">
                    <Button variant="ghost" size="sm" as-child>
                        <Link
                            :href="
                                createSet({
                                    query: { course: course.id, unit: unit.id },
                                })
                            "
                        >
                            <Plus />
                            Add set
                        </Link>
                    </Button>
                    <Button variant="ghost" size="sm" as-child>
                        <Link
                            :href="
                                createTest(course.id, {
                                    query: { unit: unit.id },
                                })
                            "
                        >
                            <ClipboardList />
                            Test
                        </Link>
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        :disabled="index === 0"
                        aria-label="Move unit up"
                        @click="move(unit, 'up')"
                    >
                        <ArrowUp />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        :disabled="index === units.length - 1"
                        aria-label="Move unit down"
                        @click="move(unit, 'down')"
                    >
                        <ArrowDown />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label="Rename unit"
                        @click="startRename(unit)"
                    >
                        <Pencil />
                    </Button>
                    <Dialog>
                        <DialogTrigger as-child>
                            <Button
                                variant="ghost"
                                size="icon"
                                aria-label="Delete unit"
                            >
                                <Trash2 />
                            </Button>
                        </DialogTrigger>
                        <DialogContent>
                            <DialogHeader>
                                <DialogTitle>Delete this unit?</DialogTitle>
                                <DialogDescription>
                                    This deletes "{{ unit.name }}". Its
                                    {{ plural(unit.sets.length, 'set') }} stay
                                    in this course, under "No unit."
                                </DialogDescription>
                            </DialogHeader>
                            <Form
                                v-bind="destroyUnit.form(unit.id)"
                                :options="{ preserveScroll: true }"
                                v-slot="{ processing }"
                            >
                                <DialogFooter class="gap-2">
                                    <DialogClose as-child>
                                        <Button
                                            type="button"
                                            variant="secondary"
                                        >
                                            Cancel
                                        </Button>
                                    </DialogClose>
                                    <Button
                                        type="submit"
                                        variant="destructive"
                                        :disabled="processing"
                                    >
                                        Delete unit
                                    </Button>
                                </DialogFooter>
                            </Form>
                        </DialogContent>
                    </Dialog>
                </div>
            </div>

            <div
                v-if="unit.sets.length"
                class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
            >
                <SetCard
                    v-for="studySet in unit.sets"
                    :key="studySet.id"
                    :study-set="studySet"
                    :class="dragged?.set.id === studySet.id ? 'opacity-50' : ''"
                    @dragstart="startDrag($event, studySet, unit.id)"
                    @dragend="endDrag"
                >
                    <template #actions>
                        <DropdownMenu>
                            <DropdownMenuTrigger as-child>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-8"
                                    :aria-label="`Move ${studySet.title}`"
                                    title="Move to another unit"
                                >
                                    <FolderInput />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end">
                                <DropdownMenuLabel>Move to</DropdownMenuLabel>
                                <DropdownMenuItem
                                    v-for="target in units"
                                    :key="target.id"
                                    :disabled="target.id === unit.id"
                                    @select="moveSet(studySet, target.id)"
                                >
                                    {{ target.name }}
                                </DropdownMenuItem>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem
                                    @select="moveSet(studySet, null)"
                                >
                                    No unit
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </template>
                </SetCard>
            </div>
            <p
                v-else
                class="rounded-xl border border-dashed bg-background p-4 text-sm text-muted-foreground"
            >
                {{ dragged ? 'Drop a set here.' : 'No sets in this unit yet.' }}
            </p>
        </section>

        <section
            v-if="showNoUnit"
            class="grid gap-3 transition"
            :class="dropClass(null)"
            @dragover="dragOver($event, null)"
            @dragleave="dragLeave"
            @drop.prevent="drop(null)"
        >
            <div class="flat-panel">
                <h2 class="text-lg font-semibold">No unit</h2>
                <p class="text-sm text-muted-foreground">
                    Sets in this course that are not in a unit.
                </p>
            </div>
            <div
                v-if="setsWithoutUnit.length"
                class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
            >
                <SetCard
                    v-for="studySet in setsWithoutUnit"
                    :key="studySet.id"
                    :study-set="studySet"
                    :class="dragged?.set.id === studySet.id ? 'opacity-50' : ''"
                    @dragstart="startDrag($event, studySet, null)"
                    @dragend="endDrag"
                >
                    <template v-if="units.length" #actions>
                        <DropdownMenu>
                            <DropdownMenuTrigger as-child>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="size-8"
                                    :aria-label="`Move ${studySet.title}`"
                                    title="Move to a unit"
                                >
                                    <FolderInput />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end">
                                <DropdownMenuLabel>Move to</DropdownMenuLabel>
                                <DropdownMenuItem
                                    v-for="target in units"
                                    :key="target.id"
                                    @select="moveSet(studySet, target.id)"
                                >
                                    {{ target.name }}
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </template>
                </SetCard>
            </div>
            <p
                v-else
                class="rounded-xl border border-dashed bg-background p-4 text-sm text-muted-foreground"
            >
                Drop a set here to take it out of its unit.
            </p>
        </section>

        <form
            class="flat-fill grid gap-2 rounded-xl border bg-muted/40 p-4"
            @submit.prevent="addUnit"
        >
            <label for="new-unit" class="text-sm font-medium">Add a unit</label>
            <div class="flex flex-wrap gap-2">
                <Input
                    id="new-unit"
                    v-model="newUnit.name"
                    class="max-w-sm"
                    required
                />
                <Button type="submit" :disabled="newUnit.processing">
                    <Plus />
                    Add unit
                </Button>
            </div>
            <InputError :message="newUnit.errors.name" />
        </form>
    </div>
</template>
