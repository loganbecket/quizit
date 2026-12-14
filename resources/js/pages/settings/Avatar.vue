<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import {
    Check,
    Crown,
    Glasses,
    Scissors,
    Shirt,
    Shuffle,
    Smile,
    Sparkles,
} from '@lucide/vue';
import { watchDebounced } from '@vueuse/core';
import { computed, reactive, ref } from 'vue';
import type { Component } from 'vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import UserAvatar from '@/components/UserAvatar.vue';
import { avatarDataUri, hidesHair, usesHatColor } from '@/lib/avatar';
import type { AvatarView } from '@/lib/avatar';
import { edit, update } from '@/routes/avatar';
import type { AvatarChoices, AvatarOptions, AvatarPart } from '@/types';

/**
 * The avatar maker. Each tab shows a picture of the avatar with each choice, so a child
 * can pick without reading. Changes save on their own a moment after the last click.
 */
defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Avatar settings',
                href: edit(),
            },
        ],
    },
});

const props = defineProps<{
    options: AvatarOptions;
}>();

type SinglePart = Exclude<AvatarPart, 'decorations'>;

type Section =
    | {
          kind: 'pictures';
          part: SinglePart;
          title: string;
          view: AvatarView;
          visible?: () => boolean;
          note?: () => string | null;
      }
    | {
          kind: 'colors';
          part: SinglePart;
          title: string;
          visible?: () => boolean;
      }
    | { kind: 'decorations'; title: string };

type Tab = {
    key: string;
    title: string;
    icon: Component;
    sections: Section[];
};

const saved = usePage().props.auth.user.avatar;
const avatar = reactive<AvatarChoices>({
    ...saved,
    decorations: [...saved.decorations],
});

const tabs: Tab[] = [
    {
        key: 'hair',
        title: 'Hair',
        icon: Scissors,
        sections: [
            {
                kind: 'pictures',
                part: 'hair',
                title: 'Hairstyle',
                view: 'head',
                note: () =>
                    hidesHair(avatar.hat)
                        ? 'Your hat covers your hair. Pick “No hat” on the Hats tab to show it.'
                        : null,
            },
            { kind: 'colors', part: 'hairColor', title: 'Hair color' },
        ],
    },
    {
        key: 'face',
        title: 'Face',
        icon: Smile,
        sections: [
            { kind: 'colors', part: 'skin', title: 'Skin' },
            { kind: 'pictures', part: 'eyes', title: 'Eyes', view: 'face' },
            {
                kind: 'pictures',
                part: 'eyebrows',
                title: 'Eyebrows',
                view: 'face',
            },
            { kind: 'pictures', part: 'mouth', title: 'Mouth', view: 'face' },
        ],
    },
    {
        key: 'glasses',
        title: 'Glasses',
        icon: Glasses,
        sections: [
            {
                kind: 'pictures',
                part: 'glasses',
                title: 'Glasses',
                view: 'face',
            },
            {
                kind: 'colors',
                part: 'glassesColor',
                title: 'Glasses color',
                visible: () => avatar.glasses !== 'none',
            },
        ],
    },
    {
        key: 'hats',
        title: 'Hats',
        icon: Crown,
        sections: [
            { kind: 'pictures', part: 'hat', title: 'Hat', view: 'head' },
            {
                kind: 'colors',
                part: 'hatColor',
                title: 'Hat color',
                visible: () => usesHatColor(avatar.hat),
            },
        ],
    },
    {
        key: 'clothes',
        title: 'Clothes',
        icon: Shirt,
        sections: [
            {
                kind: 'pictures',
                part: 'clothes',
                title: 'Clothes',
                view: 'full',
            },
            {
                kind: 'pictures',
                part: 'shirtPicture',
                title: 'Shirt picture',
                view: 'full',
                visible: () => avatar.clothes === 'graphicShirt',
            },
            { kind: 'colors', part: 'clothesColor', title: 'Clothes color' },
        ],
    },
    {
        key: 'extras',
        title: 'Extras',
        icon: Sparkles,
        sections: [
            {
                kind: 'decorations',
                title: 'Decorations (pick as many as you like)',
            },
            { kind: 'colors', part: 'background', title: 'Background' },
        ],
    },
];

const activeKey = ref(tabs[0].key);
const activeTab = computed(
    () => tabs.find((tab) => tab.key === activeKey.value) ?? tabs[0],
);
const sections = computed(() =>
    activeTab.value.sections.filter(
        (section) =>
            !('visible' in section) || !section.visible || section.visible(),
    ),
);

/**
 * The picture for one choice: the avatar as it is now, with that choice in place. A hat
 * from Avataaars hides the hair, so the hairstyle pictures leave the hat off.
 */
function picture(part: SinglePart, key: string, view: AvatarView): string {
    const choices: AvatarChoices = { ...avatar, [part]: key };

    if (part === 'hair' && hidesHair(avatar.hat)) {
        choices.hat = 'none';
    }

    return avatarDataUri(choices, view);
}

function decorationPicture(key: string): string {
    return avatarDataUri({ ...avatar, decorations: [key] }, 'full');
}

function toggleDecoration(key: string): void {
    const index = avatar.decorations.indexOf(key);

    if (index === -1) {
        avatar.decorations.push(key);
    } else {
        avatar.decorations.splice(index, 1);
    }
}

// Light colors get a dark check mark, and dark colors get a white one.
function isLight(hex: string): boolean {
    const value = parseInt(hex.slice(1), 16);
    const r = (value >> 16) & 255;
    const g = (value >> 8) & 255;
    const b = value & 255;

    return 0.299 * r + 0.587 * g + 0.114 * b > 150;
}

function randomKey(part: AvatarPart): string {
    const choices = props.options[part];

    return choices[Math.floor(Math.random() * choices.length)].key;
}

function surprise(): void {
    (Object.keys(props.options) as AvatarPart[]).forEach((part) => {
        if (part !== 'decorations') {
            avatar[part] = randomKey(part);
        }
    });

    avatar.decorations = props.options.decorations
        .map((choice) => choice.key)
        .filter(() => Math.random() < 0.25);
}

const status = ref<'idle' | 'saving' | 'saved' | 'failed'>('idle');

watchDebounced(
    () => JSON.stringify(avatar),
    () => {
        status.value = 'saving';
        router.patch(
            update.url(),
            { ...avatar },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => (status.value = 'saved'),
                onError: () => (status.value = 'failed'),
            },
        );
    },
    { debounce: 600 },
);

const statusText = computed(
    () =>
        ({
            idle: 'Your changes save on their own.',
            saving: 'Saving…',
            saved: 'Saved!',
            failed: 'Your avatar did not save. Try again.',
        })[status.value],
);
</script>

<template>
    <Head title="Avatar settings" />

    <h1 class="sr-only">Avatar settings</h1>

    <div class="space-y-8">
        <Heading
            variant="small"
            title="Your avatar"
            description="Pick hair, a face, glasses, a hat, and more"
        />

        <div class="flex flex-col items-center gap-4 sm:flex-row sm:items-end">
            <UserAvatar
                :avatar="avatar"
                alt="Your avatar"
                class="size-44 rounded-3xl shadow-sm"
            />
            <div class="flex flex-col items-center gap-2 sm:items-start">
                <Button type="button" variant="outline" @click="surprise">
                    <Shuffle />
                    Surprise me!
                </Button>
                <p
                    class="text-sm"
                    :class="
                        status === 'failed'
                            ? 'text-destructive'
                            : 'text-muted-foreground'
                    "
                    aria-live="polite"
                >
                    {{ statusText }}
                </p>
            </div>
        </div>

        <div class="space-y-6">
            <div
                class="flex flex-wrap gap-2"
                role="tablist"
                aria-label="Avatar parts"
            >
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    type="button"
                    role="tab"
                    class="flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-sm font-medium transition outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    :class="
                        activeKey === tab.key
                            ? 'border-primary bg-primary text-primary-foreground'
                            : 'hover:bg-muted'
                    "
                    :aria-selected="activeKey === tab.key"
                    @click="activeKey = tab.key"
                >
                    <component :is="tab.icon" class="size-4" />
                    {{ tab.title }}
                </button>
            </div>

            <div role="tabpanel" class="space-y-6">
                <div
                    v-for="section in sections"
                    :key="
                        section.kind === 'decorations'
                            ? 'decorations'
                            : section.part
                    "
                    class="space-y-3"
                >
                    <p class="text-sm font-medium">{{ section.title }}</p>

                    <div
                        v-if="section.kind === 'colors'"
                        class="flex flex-wrap gap-2.5"
                    >
                        <button
                            v-for="choice in options[section.part]"
                            :key="choice.key"
                            type="button"
                            class="flex size-9 items-center justify-center rounded-full border border-black/10 ring-offset-2 ring-offset-background transition outline-none hover:scale-110 focus-visible:ring-[3px] focus-visible:ring-ring"
                            :class="[
                                avatar[section.part] === choice.key
                                    ? 'ring-2 ring-primary'
                                    : '',
                                isLight(choice.key)
                                    ? 'text-neutral-900'
                                    : 'text-white',
                            ]"
                            :style="{ backgroundColor: choice.key }"
                            :title="choice.name"
                            :aria-label="choice.name"
                            :aria-pressed="avatar[section.part] === choice.key"
                            @click="avatar[section.part] = choice.key"
                        >
                            <Check
                                v-if="avatar[section.part] === choice.key"
                                class="size-4"
                            />
                        </button>
                    </div>

                    <div
                        v-else-if="section.kind === 'decorations'"
                        class="grid grid-cols-3 gap-2 sm:grid-cols-6"
                    >
                        <button
                            v-for="choice in options.decorations"
                            :key="choice.key"
                            type="button"
                            class="relative overflow-hidden rounded-xl border-2 transition outline-none hover:scale-105 focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            :class="
                                avatar.decorations.includes(choice.key)
                                    ? 'border-primary'
                                    : 'border-transparent'
                            "
                            :title="choice.name"
                            :aria-label="choice.name"
                            :aria-pressed="
                                avatar.decorations.includes(choice.key)
                            "
                            @click="toggleDecoration(choice.key)"
                        >
                            <img
                                :src="decorationPicture(choice.key)"
                                alt=""
                                class="aspect-square w-full"
                            />
                            <span
                                v-if="avatar.decorations.includes(choice.key)"
                                class="absolute top-1 right-1 flex size-5 items-center justify-center rounded-full bg-primary text-primary-foreground"
                            >
                                <Check class="size-3.5" />
                            </span>
                        </button>
                    </div>

                    <template v-else>
                        <p
                            v-if="section.note?.()"
                            class="text-sm text-muted-foreground"
                        >
                            {{ section.note() }}
                        </p>
                        <div class="grid grid-cols-4 gap-2 sm:grid-cols-6">
                            <button
                                v-for="choice in options[section.part]"
                                :key="choice.key"
                                type="button"
                                class="overflow-hidden rounded-xl border-2 transition outline-none hover:scale-105 focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                :class="
                                    avatar[section.part] === choice.key
                                        ? 'border-primary'
                                        : 'border-transparent'
                                "
                                :title="choice.name"
                                :aria-label="choice.name"
                                :aria-pressed="
                                    avatar[section.part] === choice.key
                                "
                                @click="avatar[section.part] = choice.key"
                            >
                                <img
                                    :src="
                                        picture(
                                            section.part,
                                            choice.key,
                                            section.view,
                                        )
                                    "
                                    alt=""
                                    class="aspect-square w-full"
                                />
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>
