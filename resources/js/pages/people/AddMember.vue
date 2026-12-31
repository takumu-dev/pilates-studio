<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { CircleAlert, Mail, Ticket } from '@lucide/vue';
import { computed } from 'vue';
import FormField from '@/components/FormField.vue';
import PageTitle from '@/components/PageTitle.vue';
import SelectInput from '@/components/SelectInput.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { languages } from '@/lib/languages';
import { t } from '@/lib/texts';
import HomeLocationField from '@/modules/people/HomeLocationField.vue';
import { useAccess } from '@/modules/people/useAccess';
import type { Location } from '@/modules/places/types';
import { index, show, store } from '@/routes/members';

defineOptions({
    layout: () => ({
        back: { title: t('people.members.title'), href: index() },
    }),
});

const props = defineProps<{
    /** From the search. The name "name" is the name of the studio on each page. */
    newName: string;
    locations: Location[];
    /** The member who has the address of the last try. */
    memberWithEmail: { id: number; name: string; email: string } | null;
}>();

const { ownLocationIds } = useAccess();
const form = useForm({
    name: props.newName,
    email: '',
    phone: '',
    // A new member usually stands at the front desk of this location.
    home_location_id:
        ownLocationIds.value[0] ??
        (props.locations.length === 1
            ? (props.locations[0]?.id ?? null)
            : null),
    language: 'id',
});
const firstName = computed(() => {
    const [name = ''] = form.name.trim().split(' ');

    return name === '' ? t('people.add.this_person') : name;
});
const existing = computed(() =>
    props.memberWithEmail?.email === form.email.trim().toLowerCase()
        ? props.memberWithEmail
        : null,
);

function save(event: SubmitEvent) {
    // The browser gives the first button when the user presses Enter in a field.
    const isSale = (event.submitter as HTMLButtonElement).name === 'sell';

    form.transform((data) => ({ ...data, sell: isSale })).post(store.url(), {
        preserveScroll: 'errors',
    });
}
</script>

<template>
    <Head :title="t('people.members.add')" />

    <form
        class="grid items-start gap-5 lg:grid-cols-[minmax(0,620px)_360px] lg:gap-7"
        @submit.prevent="save($event as SubmitEvent)"
    >
        <div class="grid gap-4">
            <PageTitle>{{ t('people.members.add') }}</PageTitle>
            <Alert v-if="existing" variant="destructive">
                <CircleAlert aria-hidden="true" />
                <AlertTitle>{{ t('people.members.email_used') }}</AlertTitle>
                <AlertDescription class="wrap-anywhere">
                    {{ t('people.members.email_used_by', existing) }}
                    <Link
                        :href="show(existing.id)"
                        class="font-semibold text-primary underline underline-offset-4"
                        >{{ t('people.members.open') }}</Link
                    >
                </AlertDescription>
            </Alert>
            <FormField
                id="name"
                v-slot="field"
                :label="t('auth.name')"
                :error="form.errors.name"
            >
                <Input
                    v-bind="field"
                    v-model="form.name"
                    name="name"
                    required
                    autocomplete="off"
                />
            </FormField>
            <FormField
                id="email"
                v-slot="field"
                :label="t('auth.email')"
                :help="t('people.members.email_help')"
                :error="form.errors.email"
            >
                <Input
                    v-bind="field"
                    v-model="form.email"
                    type="email"
                    name="email"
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
                    name="phone"
                    required
                    autocomplete="off"
                />
            </FormField>
            <HomeLocationField
                v-model="form.home_location_id"
                :locations="locations"
                :error="form.errors.home_location_id"
            />
            <FormField
                id="language"
                v-slot="field"
                :label="t('people.members.email_language')"
                :error="form.errors.language"
            >
                <SelectInput
                    v-bind="field"
                    v-model="form.language"
                    name="language"
                    :options="
                        languages.map(({ value, name }) => ({
                            value,
                            label: name,
                        }))
                    "
                />
            </FormField>
        </div>
        <aside class="grid gap-4 rounded-xl border bg-card p-4 lg:p-5">
            <h2 class="text-lg font-bold">{{ t('people.add.after') }}</h2>
            <p class="flex gap-3 text-md">
                <Mail class="size-5 shrink-0 text-primary" aria-hidden="true" />
                <span class="min-w-0 wrap-anywhere">{{
                    t('people.members.invitation', { name: firstName })
                }}</span>
            </p>
            <p class="flex gap-3 text-md">
                <Ticket
                    class="size-5 shrink-0 text-primary"
                    aria-hidden="true"
                />
                <span class="min-w-0 wrap-anywhere">{{
                    t('people.members.sell_next', { name: firstName })
                }}</span>
            </p>
            <Button
                type="submit"
                name="sell"
                :disabled="form.processing || existing !== null"
            >
                <Spinner v-if="form.processing" />
                {{ t('people.members.save_and_sell') }}
            </Button>
            <Button
                type="submit"
                variant="outline"
                :disabled="form.processing || existing !== null"
            >
                {{ t('people.members.save') }}
            </Button>
        </aside>
    </form>
</template>
