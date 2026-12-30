<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Lock } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/texts';
import { rolesInSentence } from '@/modules/people/roles';
import type { Role } from '@/modules/people/types';
import { schedule } from '@/routes';

defineProps<{
    roles: Role[];
}>();
</script>

<template>
    <Head
        :title="
            t('people.no_access.title', {
                roles: rolesInSentence(roles),
            })
        "
    />

    <div
        class="mx-auto mt-6 grid w-full max-w-[560px] justify-items-center gap-3 rounded-xl border bg-card p-6 text-center md:mt-14 md:p-10"
    >
        <Lock class="size-10 text-primary" aria-hidden="true" />
        <h1 class="text-lg font-bold">
            {{ t('people.no_access.title', { roles: rolesInSentence(roles) }) }}
        </h1>
        <p
            v-if="$page.props.auth.roles.length > 0"
            class="text-md text-muted-foreground"
        >
            {{
                t('people.no_access.text', {
                    own: rolesInSentence($page.props.auth.roles),
                    roles: rolesInSentence(roles, 'disjunction'),
                })
            }}
        </p>
        <Button as-child>
            <Link :href="schedule()">{{ t('people.no_access.back') }}</Link>
        </Button>
    </div>
</template>
