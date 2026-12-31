<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { TriangleAlert } from '@lucide/vue';
import { computed, ref } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import FormField from '@/components/FormField.vue';
import Heading from '@/components/Heading.vue';
import LanguageSwitch from '@/components/LanguageSwitch.vue';
import SuccessAlert from '@/components/SuccessAlert.vue';
import TextLink from '@/components/TextLink.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { localDate } from '@/lib/localTime';
import { t } from '@/lib/texts';
import HomeLocationField from '@/modules/people/HomeLocationField.vue';
import type { Location } from '@/modules/places/types';
import { privacy } from '@/routes';
import { send } from '@/routes/verification';

const props = defineProps<{
    /** null for a user who is not a member, because only a member has a home location. */
    locations: Location[] | null;
    consent: { privacyVersion: number; givenAt: string } | null;
}>();

const page = usePage();
const user = computed(() => page.props.auth.user);
const homeLocationId = ref(user.value.home_location_id);
const timeZone = computed(
    () =>
        (
            props.locations?.find(
                ({ id }) => id === user.value.home_location_id,
            ) ?? props.locations?.[0]
        )?.timeZone ?? 'UTC',
);
</script>

<template>
    <Head :title="t('settings.profile.title')" />

    <section class="grid gap-4">
        <Heading
            :title="t('settings.profile.title')"
            :description="t('settings.profile.description')"
        />

        <SuccessAlert v-if="page.props.status === 'verification-link-sent'">
            {{ t('auth.verify_email.sent') }}
        </SuccessAlert>
        <Alert
            v-if="page.props.mustVerifyEmail && !user.email_verified_at"
            variant="warning"
        >
            <TriangleAlert aria-hidden="true" />
            <AlertTitle>{{
                t('settings.profile.email_not_confirmed')
            }}</AlertTitle>
            <AlertDescription>
                <Link
                    :href="send()"
                    as="button"
                    class="min-h-11 font-semibold text-primary underline underline-offset-4"
                >
                    {{ t('auth.verify_email.send_again') }}
                </Link>
            </AlertDescription>
        </Alert>

        <Form
            v-slot="{ errors, processing }"
            v-bind="ProfileController.update.form()"
            class="grid gap-4"
        >
            <FormField
                id="name"
                v-slot="field"
                :label="t('auth.name')"
                :error="errors.name"
            >
                <Input
                    v-bind="field"
                    name="name"
                    :default-value="user.name"
                    required
                    autocomplete="name"
                />
            </FormField>
            <FormField
                id="email"
                v-slot="field"
                :label="t('auth.email')"
                :error="errors.email"
            >
                <Input
                    v-bind="field"
                    type="email"
                    name="email"
                    :default-value="user.email"
                    required
                    autocomplete="username"
                />
            </FormField>
            <FormField
                id="phone"
                v-slot="field"
                :label="t('people.add.phone')"
                :error="errors.phone"
            >
                <Input
                    v-bind="field"
                    type="tel"
                    name="phone"
                    :default-value="user.phone ?? ''"
                    autocomplete="tel"
                />
            </FormField>
            <HomeLocationField
                v-if="locations"
                v-model="homeLocationId"
                :locations="locations"
                :help="t('people.members.home_location_help')"
                :error="errors.home_location_id"
            />
            <Button
                class="justify-self-start"
                :disabled="processing"
                data-test="update-profile-button"
                >{{ t('settings.save') }}</Button
            >
        </Form>
    </section>

    <section class="flex items-center justify-between gap-4">
        <Heading
            :title="t('settings.language.title')"
            :description="t('settings.language.description')"
        />
        <LanguageSwitch />
    </section>

    <section v-if="consent" class="grid gap-3">
        <Heading
            :title="t('settings.privacy.title')"
            :description="t('settings.privacy.help')"
        />
        <div
            class="flex items-center justify-between gap-4 rounded-xl border bg-card px-4 py-3"
        >
            <p>
                <span class="block text-sm text-muted-foreground">{{
                    t('settings.privacy.consent')
                }}</span>
                {{
                    t('settings.privacy.version', {
                        day: localDate(consent.givenAt, timeZone),
                        version: consent.privacyVersion,
                    })
                }}
            </p>
            <TextLink :href="privacy()">{{
                t('settings.privacy.read')
            }}</TextLink>
        </div>
    </section>

    <DeleteUser />
</template>
