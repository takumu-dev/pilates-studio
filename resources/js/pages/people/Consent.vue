<script setup lang="ts">
import { Head, setLayoutProps, useForm } from '@inertiajs/vue3';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/texts';
import ConsentFields from '@/modules/people/ConsentFields.vue';
import HomeLocationField from '@/modules/people/HomeLocationField.vue';
import type { Location } from '@/modules/places/types';
import { logout } from '@/routes';
import { store } from '@/routes/consent';

const props = defineProps<{
    /** The member agreed to an older text. */
    isNewText: boolean;
    /** null when the person has a home location. */
    locations: Location[] | null;
}>();

const form = useForm({
    home_location_id: null as number | null,
    consent: false,
});

setLayoutProps({
    title: t('people.consent.title'),
    description: props.isNewText ? t('people.consent.new_text') : undefined,
});
</script>

<template>
    <Head :title="t('people.consent.title')" />

    <form class="grid gap-4" @submit.prevent="form.post(store.url())">
        <ConsentFields v-model="form.consent" :error="form.errors.consent" />
        <HomeLocationField
            v-if="locations"
            v-model="form.home_location_id"
            :locations="locations"
            :help="t('people.members.home_location_help')"
            :error="form.errors.home_location_id"
        />
        <div class="grid gap-2">
            <Button type="submit" :disabled="!form.consent || form.processing">
                <Spinner v-if="form.processing" />
                {{ t('people.consent.continue') }}
            </Button>
            <p
                v-if="!form.consent"
                class="text-center text-sm text-muted-foreground"
            >
                {{ t('people.consent.help') }}
            </p>
        </div>
    </form>
    <TextLink :href="logout()" as="button" class="justify-self-center">
        {{ t('layout.log_out') }}
    </TextLink>
</template>
