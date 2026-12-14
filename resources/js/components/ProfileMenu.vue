<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ChevronDown } from '@lucide/vue';
import { computed } from 'vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import UserAvatar from '@/components/UserAvatar.vue';
import UserMenuContent from '@/components/UserMenuContent.vue';

/**
 * The signed-in user's avatar and name in the top right corner, with the profile menu.
 */
const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <button
                type="button"
                class="flex items-center gap-2 rounded-full p-1 pr-2 text-sm font-medium transition outline-none hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50 data-[state=open]:bg-muted"
                data-test="profile-menu-button"
            >
                <UserAvatar
                    :avatar="user.avatar"
                    view="head"
                    class="size-8 overflow-hidden rounded-full"
                />
                <span class="hidden max-w-40 truncate sm:inline">
                    {{ user.name }}
                </span>
                <ChevronDown class="size-4 text-muted-foreground" />
            </button>
        </DropdownMenuTrigger>
        <DropdownMenuContent
            align="end"
            class="w-56 rounded-lg"
            :side-offset="6"
        >
            <UserMenuContent :user="user" />
        </DropdownMenuContent>
    </DropdownMenu>
</template>
