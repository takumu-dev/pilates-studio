<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { LogOut } from '@lucide/vue';
import { computed } from 'vue';
import PageTitle from '@/components/PageTitle.vue';
import PersonAvatar from '@/components/PersonAvatar.vue';
import { Button } from '@/components/ui/button';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { t } from '@/lib/texts';
import { toUrl } from '@/lib/utils';
import { useAccess } from '@/modules/people/useAccess';
import { logout } from '@/routes';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const page = usePage();
const { isCurrentUrl } = useCurrentUrl();
const { roleNames, locationNames } = useAccess();

const tabs = computed<NavItem[]>(() => [
    { title: t('settings.profile.title'), href: editProfile() },
    { title: t('settings.security.title'), href: editSecurity() },
]);
</script>

<template>
    <div class="grid w-full max-w-[620px] gap-6 pb-10">
        <header class="flex items-center gap-4">
            <PersonAvatar
                :name="page.props.auth.user.name"
                class="size-14 [&_[data-slot=avatar-fallback]]:text-lg"
            />
            <div class="min-w-0 wrap-anywhere">
                <PageTitle>{{ page.props.auth.user.name }}</PageTitle>
                <p class="text-muted-foreground">
                    <template v-if="roleNames"
                        >{{ roleNames }}, {{ locationNames }}<br
                    /></template>
                    {{ page.props.auth.user.email }}
                </p>
            </div>
        </header>

        <nav
            :aria-label="t('layout.account')"
            class="flex w-fit gap-1 rounded-full bg-muted p-1"
        >
            <Link
                v-for="tab in tabs"
                :key="toUrl(tab.href)"
                :href="tab.href"
                :aria-current="isCurrentUrl(tab.href) ? 'page' : undefined"
                class="flex h-11 items-center rounded-full px-4 text-md font-semibold text-muted-foreground outline-none hover:text-primary focus-visible:ring-[3px] focus-visible:ring-ring aria-[current]:bg-card aria-[current]:text-primary aria-[current]:shadow-sm"
            >
                {{ tab.title }}
            </Link>
        </nav>

        <slot />

        <Button variant="outline" as-child>
            <Link
                :href="logout()"
                as="button"
                data-test="logout-button"
                @click="router.flushAll()"
            >
                <LogOut aria-hidden="true" />{{ t('layout.log_out') }}
            </Link>
        </Button>
        <p class="text-center text-xs text-muted-foreground">
            {{ t('layout.version', { version: page.props.version ?? '' }) }}
        </p>
    </div>
</template>
