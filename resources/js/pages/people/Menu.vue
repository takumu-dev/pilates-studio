<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ChevronRight, Languages, LogOut, UserRound } from '@lucide/vue';
import { computed } from 'vue';
import LanguageSwitch from '@/components/LanguageSwitch.vue';
import PageTitle from '@/components/PageTitle.vue';
import PersonAvatar from '@/components/PersonAvatar.vue';
import { Button } from '@/components/ui/button';
import { useModuleMenu } from '@/lib/moduleMenu';
import { t } from '@/lib/texts';
import { useAccess } from '@/modules/people/useAccess';
import { logout } from '@/routes';
import { edit as account } from '@/routes/profile';

const page = usePage();
const { roleNames, locationNames } = useAccess();
const groups = useModuleMenu();
const items = computed(() => [
    ...groups.value.slice(1).flat(),
    { title: t('people.your_account'), href: account(), icon: UserRound },
]);
</script>

<!-- The part of the staff menu that has no space at the bottom of a phone. -->
<template>
    <Head :title="t('layout.menu')" />

    <div class="grid w-full max-w-[620px] gap-5">
        <header class="flex items-center gap-4">
            <PersonAvatar
                :name="page.props.auth.user.name"
                class="size-14 [&_[data-slot=avatar-fallback]]:text-lg"
            />
            <div class="min-w-0 wrap-anywhere">
                <PageTitle>{{ page.props.auth.user.name }}</PageTitle>
                <p v-if="roleNames" class="text-muted-foreground">
                    {{ roleNames }}, {{ locationNames }}
                </p>
            </div>
        </header>
        <ul class="divide-y overflow-hidden rounded-xl border bg-card">
            <li v-for="item in items" :key="item.title">
                <Link
                    :href="item.href"
                    class="flex h-14 items-center gap-3 px-4 font-semibold outline-none hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring focus-visible:ring-inset"
                >
                    <component
                        :is="item.icon"
                        class="size-5 text-primary"
                        aria-hidden="true"
                    />
                    <span class="flex-1">{{ item.title }}</span>
                    <ChevronRight
                        class="size-5 text-muted-foreground"
                        aria-hidden="true"
                    />
                </Link>
            </li>
            <li class="flex h-14 items-center gap-3 px-4 font-semibold">
                <Languages class="size-5 text-primary" aria-hidden="true" />
                <span class="flex-1">{{ t('layout.language') }}</span>
                <LanguageSwitch />
            </li>
        </ul>
        <Button variant="outline" as-child>
            <Link :href="logout()" as="button" @click="router.flushAll()">
                <LogOut aria-hidden="true" />{{ t('layout.log_out') }}
            </Link>
        </Button>
        <p class="text-center text-xs text-muted-foreground">
            {{ t('layout.version', { version: page.props.version ?? '' }) }}
        </p>
    </div>
</template>
