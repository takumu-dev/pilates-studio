<script setup lang="ts">
import { Head, setLayoutProps, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watchEffect } from 'vue';
import FormField from '@/components/FormField.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/texts';
import ConsentFields from '@/modules/people/ConsentFields.vue';
import { locationNames, roleNames } from '@/modules/people/roles';
import type { Role } from '@/modules/people/types';
import type { Location } from '@/modules/places/types';

const props = defineProps<{
    invitation: { name: string; email: string; roles: Role[] };
    locations: Location[];
    /** A member gives consent in a second step. */
    needsConsent: boolean;
    passwordRules: string;
    passwordHelp: string;
}>();

const page = usePage();
const title = computed(() =>
    t('people.invitation.title', {
        name: props.invitation.name.split(' ')[0] ?? '',
    }),
);
const form = useForm({
    password: '',
    password_confirmation: '',
    consent: false,
});
const step = ref(1);

watchEffect(() => {
    setLayoutProps(
        step.value === 1
            ? {
                  title: title.value,
                  description: props.needsConsent
                      ? t('people.invitation.member_description')
                      : t('people.invitation.description'),
                  step: undefined,
              }
            : {
                  title: t('people.consent.title'),
                  description: undefined,
                  step: t('auth.register.step', { step: 2 }),
              },
    );
});

function submit() {
    if (props.needsConsent && step.value === 1) {
        step.value = 2;
        window.scrollTo(0, 0);

        return;
    }

    // The signature is in the address, so the form uses the address of this page.
    form.post(page.url, {
        // The next page starts without the title and the step of this page.
        preserveState: 'errors',
        onError: (errors) => {
            if (errors.password) {
                step.value = 1;
                form.reset('password', 'password_confirmation');
            }
        },
    });
}
</script>

<template>
    <Head :title="title" />

    <form class="grid gap-4" @submit.prevent="submit">
        <template v-if="step === 1">
            <p v-if="needsConsent" class="text-md font-semibold text-primary">
                {{ t('auth.register.step', { step: 1 }) }}
            </p>
            <dl class="grid gap-2 rounded-lg bg-muted px-4 py-3">
                <div>
                    <dt class="text-sm text-muted-foreground">
                        {{ t('auth.email') }}
                    </dt>
                    <dd class="wrap-anywhere">{{ invitation.email }}</dd>
                </div>
                <div v-if="!needsConsent">
                    <dt class="text-sm text-muted-foreground">
                        {{ t('people.team.roles') }}
                    </dt>
                    <dd>
                        {{ roleNames(invitation.roles) }},
                        {{
                            locationNames(
                                invitation.roles,
                                locations.map(({ id }) => id),
                                locations,
                            )
                        }}
                    </dd>
                </div>
            </dl>
            <FormField
                id="password"
                v-slot="field"
                :label="t('auth.reset_password.new_password')"
                :help="passwordHelp"
                :error="form.errors.password"
            >
                <PasswordInput
                    v-bind="field"
                    v-model="form.password"
                    name="password"
                    required
                    autocomplete="new-password"
                    autofocus
                    :passwordrules="passwordRules"
                />
            </FormField>
            <FormField
                id="password_confirmation"
                v-slot="field"
                :label="t('auth.password_again')"
                :error="form.errors.password_confirmation"
            >
                <PasswordInput
                    v-bind="field"
                    v-model="form.password_confirmation"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    :passwordrules="passwordRules"
                />
            </FormField>
            <Button type="submit" :disabled="form.processing">
                <Spinner v-if="form.processing" />
                {{
                    needsConsent
                        ? t('people.invitation.to_consent')
                        : t('people.invitation.accept')
                }}
            </Button>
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
                >
                    <Spinner v-if="form.processing" />
                    {{ t('people.invitation.accept') }}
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
</template>
