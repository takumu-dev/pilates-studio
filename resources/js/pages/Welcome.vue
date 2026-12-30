<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/texts';
import { login, register, schedule } from '@/routes';

defineOptions({
    layout: () => ({ title: t('layout.welcome') }),
});

const page = usePage();
</script>

<template>
    <Head :title="t('layout.welcome')" />

    <Button v-if="page.props.auth.user" as-child>
        <Link :href="schedule()">{{ t('schedule.title') }}</Link>
    </Button>
    <template v-else>
        <Button as-child>
            <Link :href="login()">{{ t('auth.log_in.title') }}</Link>
        </Button>
        <Button variant="outline" as-child>
            <Link :href="register()">{{ t('auth.register.title') }}</Link>
        </Button>
    </template>
</template>
