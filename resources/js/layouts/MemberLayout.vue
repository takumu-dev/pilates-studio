<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronLeft, UserRound } from '@lucide/vue';
import { computed } from 'vue';
import LanguageSwitch from '@/components/LanguageSwitch.vue';
import PersonAvatar from '@/components/PersonAvatar.vue';
import TabBar from '@/components/TabBar.vue';
import { Toaster } from '@/components/ui/sonner';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useModuleMenu } from '@/lib/moduleMenu';
import { t } from '@/lib/texts';
import { edit as account } from '@/routes/profile';
import type { NavItem } from '@/types';

defineProps<{
    /** The page that this page belongs to. On a phone, this page then has no menu. */
    back?: NavItem;
}>();

const page = usePage();
const { isCurrentOrParentUrl } = useCurrentUrl();

const groups = useModuleMenu();
const menu = computed<NavItem[]>(() => groups.value.flat());
const tabs = computed<NavItem[]>(() => [
    ...menu.value,
    {
        title: t('layout.account'),
        href: account(),
        icon: UserRound,
        areas: ['/settings'],
    },
]);
</script>

<template>
    <div class="flex min-h-svh flex-col">
        <header
            class="sticky top-0 z-10 bg-background lg:border-b print:hidden"
        >
            <div
                class="mx-auto hidden h-18 max-w-[1120px] items-center gap-8 px-6 lg:flex"
            >
                <span class="text-xl font-bold tracking-tight text-primary">{{
                    page.props.name
                }}</span>
                <nav :aria-label="t('layout.menu')" class="flex flex-1 gap-1">
                    <Link
                        v-for="item in menu"
                        :key="item.title"
                        :href="item.href"
                        :aria-current="
                            isCurrentOrParentUrl(item.href) ? 'page' : undefined
                        "
                        class="flex h-11 items-center gap-2 rounded-full px-4 font-semibold text-muted-foreground outline-none hover:text-primary focus-visible:ring-[3px] focus-visible:ring-ring aria-[current]:bg-accent aria-[current]:text-primary"
                    >
                        <component
                            :is="item.icon"
                            class="size-5"
                            aria-hidden="true"
                        />
                        {{ item.title }}
                    </Link>
                </nav>
                <LanguageSwitch />
                <Link
                    :href="account()"
                    class="flex min-h-11 items-center gap-2 rounded-full font-semibold outline-none focus-visible:ring-[3px] focus-visible:ring-ring"
                >
                    <PersonAvatar :name="page.props.auth.user.name" />
                    <span class="max-w-48 truncate">{{
                        page.props.auth.user.name
                    }}</span>
                </Link>
            </div>
            <div class="flex h-14 items-center px-4 lg:hidden">
                <template v-if="back">
                    <Link
                        :href="back.href"
                        :aria-label="t('layout.back')"
                        class="-ml-2 grid size-11 place-items-center rounded-full outline-none focus-visible:ring-[3px] focus-visible:ring-ring"
                    >
                        <ChevronLeft class="size-6" aria-hidden="true" />
                    </Link>
                    <span class="flex-1 pr-9 text-center font-semibold">{{
                        back.title
                    }}</span>
                </template>
                <template v-else>
                    <span
                        class="flex-1 text-lg font-bold tracking-tight text-primary"
                        >{{ page.props.name }}</span
                    >
                    <LanguageSwitch />
                </template>
            </div>
        </header>

        <main
            class="mx-auto flex w-full max-w-[1120px] flex-1 flex-col px-4 pt-2 lg:px-6 lg:pt-8"
        >
            <Link
                v-if="back"
                :href="back.href"
                class="mb-1 -ml-1 hidden h-11 items-center gap-1 self-start font-semibold text-primary hover:underline lg:inline-flex print:hidden"
            >
                <ChevronLeft class="size-5" aria-hidden="true" />
                {{ t('layout.back') }}
            </Link>
            <slot />
        </main>

        <TabBar v-if="!back" :items="tabs" class="lg:hidden print:hidden" />
        <Toaster
            position="top-center"
            :container-aria-label="t('layout.messages')"
        />
    </div>
</template>
