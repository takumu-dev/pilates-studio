<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { t } from '@/lib/texts';
import { update } from '@/routes/language';

// The name of a language is always in this language, so that each visitor can find it.
const languages = [
    { value: 'id', label: 'ID', name: 'Bahasa Indonesia' },
    { value: 'en', label: 'EN', name: 'English' },
];

const page = usePage();
</script>

<template>
    <div
        role="group"
        :aria-label="t('layout.language')"
        class="inline-flex shrink-0 rounded-full bg-muted p-0.5"
    >
        <Link
            v-for="{ value, label, name } in languages"
            :key="value"
            as="button"
            :href="update()"
            :data="{ language: value }"
            preserve-scroll
            :aria-label="name"
            :aria-pressed="page.props.locale === value"
            :lang="value"
            class="h-11 min-w-11 rounded-full px-3 text-sm font-semibold text-muted-foreground outline-none hover:text-primary focus-visible:ring-[3px] focus-visible:ring-ring aria-pressed:bg-card aria-pressed:text-primary aria-pressed:shadow-sm lg:h-10"
        >
            {{ label }}
        </Link>
    </div>
</template>
