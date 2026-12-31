<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Mail, ShieldCheck } from '@lucide/vue';
import { computed } from 'vue';
import FormField from '@/components/FormField.vue';
import PageTitle from '@/components/PageTitle.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/texts';
import RoleFields from '@/modules/people/RoleFields.vue';
import type { TeamRole } from '@/modules/people/types';
import type { Location } from '@/modules/places/types';
import { index, store } from '@/routes/team';

defineOptions({
    layout: () => ({
        back: { title: t('people.team.title'), href: index() },
    }),
});

const props = defineProps<{
    locations: Location[];
    canChooseManagers: boolean;
}>();

const [first, ...others] = props.locations;
const form = useForm({
    name: '',
    email: '',
    phone: '',
    roles: [] as TeamRole[],
    // Without a choice, the only location is correct.
    locations: first && others.length === 0 ? [first.id] : [],
});
const firstName = computed(() => {
    const [name = ''] = form.name.trim().split(' ');

    return name === '' ? t('people.add.this_person') : name;
});
</script>

<template>
    <Head :title="t('people.add.title')" />

    <form
        class="grid items-start gap-5 lg:grid-cols-[minmax(0,620px)_360px] lg:gap-7"
        @submit.prevent="form.post(store.url(), { preserveScroll: 'errors' })"
    >
        <div class="grid gap-4">
            <PageTitle>{{ t('people.add.title') }}</PageTitle>
            <FormField
                id="name"
                v-slot="field"
                :label="t('auth.name')"
                :error="form.errors.name"
            >
                <Input
                    v-bind="field"
                    v-model="form.name"
                    required
                    autocomplete="off"
                />
            </FormField>
            <FormField
                id="email"
                v-slot="field"
                :label="t('auth.email')"
                :error="form.errors.email"
            >
                <Input
                    v-bind="field"
                    v-model="form.email"
                    type="email"
                    required
                    autocomplete="off"
                />
            </FormField>
            <FormField
                id="phone"
                v-slot="field"
                :label="t('people.add.phone')"
                :error="form.errors.phone"
            >
                <Input
                    v-bind="field"
                    v-model="form.phone"
                    type="tel"
                    required
                    autocomplete="off"
                />
            </FormField>
            <RoleFields
                v-model:roles="form.roles"
                v-model:location-ids="form.locations"
                :locations="locations"
                :can-choose-managers="canChooseManagers"
                :errors="form.errors"
            />
        </div>
        <aside class="grid gap-4 rounded-xl border bg-card p-4 lg:p-5">
            <h2 class="text-lg font-bold">{{ t('people.add.after') }}</h2>
            <ul class="grid gap-3 text-md">
                <li class="flex gap-3">
                    <Mail
                        class="size-5 shrink-0 text-primary"
                        aria-hidden="true"
                    />
                    <span class="min-w-0 wrap-anywhere">{{
                        t('people.add.invitation', { name: firstName })
                    }}</span>
                </li>
                <li v-if="canChooseManagers" class="flex gap-3">
                    <ShieldCheck
                        class="size-5 shrink-0 text-primary"
                        aria-hidden="true"
                    />
                    {{ t('people.add.two_factor') }}
                </li>
            </ul>
            <Button type="submit" :disabled="form.processing">
                <Spinner v-if="form.processing" />
                {{ t('people.add.send') }}
            </Button>
        </aside>
    </form>
</template>
