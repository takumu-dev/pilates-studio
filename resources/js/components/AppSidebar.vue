<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { LayoutGrid } from '@lucide/vue';
import { computed, onUnmounted } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { moduleMenu } from '@/lib/moduleMenu';
import { t } from '@/lib/texts';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const mainNavItems = computed<NavItem[]>(() => [
    {
        title: t('layout.dashboard'),
        href: dashboard(),
        icon: LayoutGrid,
    },
    ...moduleMenu.map((item) => ({ ...item, title: t(item.title) })),
]);

// On a phone, the menu is in front of the page.
const { setOpenMobile } = useSidebar();
const closeMenu = () => {
    setOpenMobile(false);
};
// A tap on the link of the open page starts a visit, but it does not navigate.
onUnmounted(router.on('start', closeMenu));
onUnmounted(router.on('navigate', closeMenu));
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
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
