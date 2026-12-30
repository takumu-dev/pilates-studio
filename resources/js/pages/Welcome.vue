<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import LanguageSwitch from '@/components/LanguageSwitch.vue';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/texts';
import { dashboard, login, register } from '@/routes';

const page = usePage();
</script>

<template>
    <Head :title="t('layout.welcome')" />

    <main
        class="relative flex min-h-svh flex-col items-center justify-center gap-8 bg-background p-6 text-foreground"
    >
        <LanguageSwitch class="absolute top-4 right-4" />
        <div class="flex flex-col items-center gap-4 text-center">
            <AppLogoIcon class="size-12" />
            <h1 class="text-2xl font-semibold">{{ page.props.name }}</h1>
        </div>

        <nav class="flex w-full max-w-xs flex-col gap-3">
            <Button v-if="page.props.auth.user" as-child>
                <Link :href="dashboard()">{{ t('layout.dashboard') }}</Link>
            </Button>
            <template v-else>
                <Button as-child>
                    <Link :href="login()">{{ t('auth.log_in.title') }}</Link>
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="register()">{{
                        t('auth.register.title')
                    }}</Link>
                </Button>
            </template>
        </nav>
    </main>
</template>
