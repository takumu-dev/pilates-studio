<script setup lang="ts">
import { Head, setLayoutProps } from '@inertiajs/vue3';
import { Alert, AlertTitle } from '@/components/ui/alert';
import { t } from '@/lib/texts';

const props = defineProps<{
    privacyVersion: number;
}>();

setLayoutProps({
    title: t('people.privacy.title'),
    description: t('people.privacy.version', { version: props.privacyVersion }),
});

const parts = [
    {
        title: t('people.privacy.data_title'),
        text: t('people.privacy.data_text'),
    },
    {
        title: t('people.privacy.use_title'),
        text: t('people.privacy.use_text'),
    },
    {
        title: t('people.privacy.who_title'),
        text: t('people.privacy.who_text'),
    },
    {
        title: t('people.privacy.rights_title'),
        text: t('people.privacy.rights_text'),
    },
];
</script>

<template>
    <Head :title="t('people.privacy.title')" />

    <Alert>
        <AlertTitle>{{ t('people.privacy.example') }}</AlertTitle>
    </Alert>
    <section v-for="{ title, text } in parts" :key="title" class="grid gap-1.5">
        <h2 class="text-lg font-bold">{{ title }}</h2>
        <p>{{ text }}</p>
    </section>
</template>
