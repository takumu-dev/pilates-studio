<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronLeft, MapPin, Menu } from '@lucide/vue';
import { computed } from 'vue';
import LanguageSwitch from '@/components/LanguageSwitch.vue';
import PersonAvatar from '@/components/PersonAvatar.vue';
import TabBar from '@/components/TabBar.vue';
import { Toaster } from '@/components/ui/sonner';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useModuleMenu } from '@/lib/moduleMenu';
import { t } from '@/lib/texts';
import { toUrl } from '@/lib/utils';
import { useAccess } from '@/modules/people/useAccess';
import { menu } from '@/routes';
import { edit as account } from '@/routes/profile';
import type { NavItem } from '@/types';

defineProps<{
    back?: NavItem;
}>();

const page = usePage();
const { isCurrentOrParentUrl } = useCurrentUrl();
const { roleNames, locationNames } = useAccess();

const groups = useModuleMenu();
/** A phone and a tablet have space for the daily work. The page "Menu" has the other items. */
const tabs = computed<NavItem[]>(() => {
    const [work = [], ...others] = groups.value;

    return [
        ...work,
        {
            title: t('layout.menu'),
            href: menu(),
            icon: Menu,
            areas: [
                '/menu',
                '/settings',
                ...others.flat().map((item) => toUrl(item.href)),
            ],
        },
    ];
});
</script>

<template>
    <div
        class="min-h-svh md:grid md:grid-cols-[100px_minmax(0,1fr)] lg:grid-cols-[248px_minmax(0,1fr)] print:block"
    >
        <aside class="hidden border-r bg-card md:block print:hidden">
            <TabBar :items="tabs" vertical class="lg:hidden" />
            <div
                class="sticky top-0 hidden h-svh flex-col overflow-y-auto px-4 pt-4 pb-3 lg:flex"
            >
                <span
                    class="mb-3 px-2 text-xl font-bold tracking-tight text-primary"
                    >{{ page.props.name }}</span
                >
                <p
                    class="flex h-12 shrink-0 items-center gap-2 rounded-lg border-[1.5px] border-input px-3 text-md font-semibold"
                >
                    <MapPin class="size-5 text-primary" aria-hidden="true" />
                    <span class="truncate">{{ locationNames }}</span>
                </p>
                <nav :aria-label="t('layout.menu')" class="mt-3">
                    <ul
                        v-for="(items, index) in groups.filter(
                            ({ length }) => length > 0,
                        )"
                        :key="index"
                        class="not-first:mt-2 not-first:border-t not-first:pt-2"
                    >
                        <li v-for="item in items" :key="item.title">
                            <Link
                                :href="item.href"
                                :aria-current="
                                    isCurrentOrParentUrl(item.href)
                                        ? 'page'
                                        : undefined
                                "
                                class="flex h-11 items-center gap-3 rounded-full px-3 text-md font-semibold text-muted-foreground outline-none hover:text-primary focus-visible:ring-[3px] focus-visible:ring-ring aria-[current]:bg-accent aria-[current]:text-primary"
                            >
                                <component
                                    :is="item.icon"
                                    class="size-5"
                                    aria-hidden="true"
                                />
                                {{ item.title }}
                            </Link>
                        </li>
                    </ul>
                </nav>
                <p class="mt-auto px-3 pt-2 text-xs text-muted-foreground">
                    {{
                        t('layout.version', {
                            version: page.props.version ?? '',
                        })
                    }}
                </p>
            </div>
        </aside>

        <div class="flex min-h-svh min-w-0 flex-col">
            <header class="border-b bg-background print:hidden">
                <div
                    class="hidden h-18 items-center justify-end gap-4 px-6 md:flex lg:px-8"
                >
                    <LanguageSwitch class="max-lg:hidden" />
                    <Link
                        :href="account()"
                        class="flex min-h-11 items-center gap-2.5 rounded-full outline-none focus-visible:ring-[3px] focus-visible:ring-ring"
                    >
                        <PersonAvatar :name="page.props.auth.user.name" />
                        <span class="max-w-48 leading-tight max-lg:sr-only">
                            <span class="block truncate font-semibold">{{
                                page.props.auth.user.name
                            }}</span>
                            <span
                                class="block truncate text-sm text-muted-foreground"
                                >{{ roleNames }}</span
                            >
                        </span>
                    </Link>
                </div>
                <div class="flex h-14 items-center px-4 md:hidden">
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
                    <p
                        v-else
                        class="flex min-w-0 items-center gap-1.5 text-lg font-bold"
                    >
                        <MapPin
                            class="size-5 shrink-0 text-primary"
                            aria-hidden="true"
                        />
                        <span class="truncate">{{ locationNames }}</span>
                    </p>
                </div>
            </header>

            <main
                class="flex w-full flex-1 flex-col px-4 pt-4 pb-6 md:px-6 md:pt-6 lg:px-8 lg:pt-7 lg:pb-10"
            >
                <Link
                    v-if="back"
                    :href="back.href"
                    class="-mt-2 -ml-1 hidden h-11 items-center gap-1 self-start font-semibold text-primary hover:underline md:inline-flex print:hidden"
                >
                    <ChevronLeft class="size-5" aria-hidden="true" />
                    {{ t('layout.back') }}
                </Link>
                <slot />
            </main>

            <TabBar v-if="!back" :items="tabs" class="md:hidden print:hidden" />
        </div>
        <Toaster
            position="top-center"
            :container-aria-label="t('layout.messages')"
        />
    </div>
</template>
