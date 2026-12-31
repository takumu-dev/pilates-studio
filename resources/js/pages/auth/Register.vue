<script setup lang="ts">
import { Head, Link, setLayoutProps, useForm } from '@inertiajs/vue3';
import { computed, ref, watchEffect } from 'vue';
import FormField from '@/components/FormField.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/texts';
import ConsentFields from '@/modules/people/ConsentFields.vue';
import HomeLocationField from '@/modules/people/HomeLocationField.vue';
import type { Location } from '@/modules/places/types';
import { login } from '@/routes';
import { store } from '@/routes/register';

const props = defineProps<{
    locations: Location[];
    passwordRules: string;
    passwordHelp: string;
}>();

const [first, ...others] = props.locations;
const form = useForm({
    name: '',
    email: '',
    phone: '',
    // Without a choice, the only location is correct.
    home_location_id: first && others.length === 0 ? first.id : null,
    password: '',
    consent: false,
});
const step = ref(1);
const title = computed(() =>
    step.value === 1 ? t('auth.register.title') : t('people.consent.title'),
);

watchEffect(() => {
    setLayoutProps({
        title: title.value,
        step: t('auth.register.step', { step: step.value }),
    });
});

/** The browser keeps the data of step 1. The server gets it together with the consent. */
function submit() {
    if (step.value === 1) {
        step.value = 2;
        window.scrollTo(0, 0);

        return;
    }

    form.post(store.url(), {
        // The next page starts without the title and the step of this page.
        preserveState: 'errors',
        onError: (errors) => {
            if (Object.keys(errors).some((field) => field !== 'consent')) {
                step.value = 1;
            }
        },
    });
}
</script>

<template>
    <Head :title="title" />

    <form class="grid gap-4" @submit.prevent="submit">
        <template v-if="step === 1">
            <FormField
                id="name"
                v-slot="field"
                :label="t('auth.name')"
                :error="form.errors.name"
            >
                <Input
                    v-bind="field"
                    v-model="form.name"
                    v-focus
                    name="name"
                    required
                    autocomplete="name"
                />
            </FormField>
            <FormField
                id="email"
                v-slot="field"
                :label="t('auth.email')"
                :help="t('auth.register.email_help')"
                :error="form.errors.email"
            >
                <Input
                    v-bind="field"
                    v-model="form.email"
                    type="email"
                    name="email"
                    required
                    autocomplete="email"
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
                    autocomplete="tel"
                />
            </FormField>
            <HomeLocationField
                v-model="form.home_location_id"
                :locations="locations"
                :help="t('people.members.home_location_help')"
                :error="form.errors.home_location_id"
            />
            <FormField
                id="password"
                v-slot="field"
                :label="t('auth.password_label')"
                :help="passwordHelp"
                :error="form.errors.password"
            >
                <PasswordInput
                    v-bind="field"
                    v-model="form.password"
                    name="password"
                    required
                    autocomplete="new-password"
                    :passwordrules="passwordRules"
                />
            </FormField>
            <Button type="submit">{{ t('auth.register.next') }}</Button>
        </template>

        <template v-else>
            <ConsentFields
                v-model="form.consent"
                :error="form.errors.consent"
            />
            <div class="grid gap-2">
                <Button
                    type="submit"
                    :disabled="!form.consent || form.processing"
                    data-test="register-user-button"
                >
                    <Spinner v-if="form.processing" />
                    {{ t('auth.register.title') }}
                </Button>
                <p
                    v-if="!form.consent"
                    class="text-center text-sm text-muted-foreground"
                >
                    {{ t('people.consent.help') }}
                </p>
            </div>
            <Button
                type="button"
                variant="ghost"
                :disabled="form.processing"
                @click="step = 1"
                >{{ t('people.consent.back') }}</Button
            >
        </template>
    </form>

    <template v-if="step === 1">
        <p class="mt-4 text-center">{{ t('auth.register.have_account') }}</p>
        <Button variant="outline" as-child>
            <Link :href="login()">{{ t('auth.log_in.title') }}</Link>
        </Button>
    </template>
</template>
