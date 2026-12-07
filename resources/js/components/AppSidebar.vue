<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { BookOpen, Layers, Lightbulb, Plus } from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import FeatureRequestDialog from '@/components/FeatureRequestDialog.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { dashboard } from '@/routes';
import { show as showCourse } from '@/routes/courses';
import { create } from '@/routes/sets';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Library',
        href: dashboard(),
        icon: Layers,
    },
    {
        title: 'New set',
        href: create(),
        icon: Plus,
    },
];

const page = usePage();
const courses = computed(() => page.props.courses ?? []);
const { isCurrentUrl } = useCurrentUrl();
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
            <SidebarGroup v-if="courses.length" class="px-2 py-0">
                <SidebarGroupLabel>Courses</SidebarGroupLabel>
                <SidebarMenu>
                    <SidebarMenuItem v-for="course in courses" :key="course.id">
                        <SidebarMenuButton
                            as-child
                            :is-active="isCurrentUrl(showCourse(course.id))"
                            :tooltip="course.name"
                        >
                            <Link :href="showCourse(course.id)">
                                <BookOpen />
                                <span>{{ course.name }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>
        </SidebarContent>

        <SidebarFooter>
            <SidebarMenu>
                <SidebarMenuItem>
                    <FeatureRequestDialog>
                        <SidebarMenuButton tooltip="Request a feature">
                            <Lightbulb />
                            <span>Request a feature</span>
                        </SidebarMenuButton>
                    </FeatureRequestDialog>
                </SidebarMenuItem>
            </SidebarMenu>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
