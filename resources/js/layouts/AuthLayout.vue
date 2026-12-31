<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import LanguageSwitch from '@/components/LanguageSwitch.vue';
import PageTitle from '@/components/PageTitle.vue';
import SpotPicture from '@/components/SpotPicture.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();

const page = usePage();
const spots = ['R1', 'R2', 'R3', 'R4', 'R5', 'R6'];
</script>

<template>
    <div class="min-h-svh lg:grid lg:grid-cols-2">
        <div
            aria-hidden="true"
            class="hidden items-center justify-center bg-floor p-16 lg:flex"
        >
            <div class="grid w-[420px] grid-cols-3 gap-6">
                <SpotPicture
                    v-for="spot in spots"
                    :key="spot"
                    kind="reformer"
                    :label="spot"
                    :selected="spot === 'R5'"
                    class="h-[190px]"
                />
            </div>
        </div>
        <div class="flex flex-col">
            <header
                class="flex h-16 items-center justify-between px-4 lg:px-10"
            >
                <Link
                    :href="home()"
                    class="inline-flex min-h-11 items-center text-lg font-bold tracking-tight text-primary"
                    >{{ page.props.name }}</Link
                >
                <LanguageSwitch />
            </header>
            <main class="mx-auto w-full max-w-[460px] px-4 pt-4 pb-10 lg:pt-10">
                <PageTitle>{{ title }}</PageTitle>
                <p v-if="description" class="mt-2">{{ description }}</p>
                <div class="mt-5 grid gap-4">
                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>
