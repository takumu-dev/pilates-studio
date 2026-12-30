<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import FormField from '@/components/FormField.vue';
import Heading from '@/components/Heading.vue';
import type { Props as ManageTwoFactorProps } from '@/components/ManageTwoFactor.vue';
import ManageTwoFactor from '@/components/ManageTwoFactor.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/texts';

type Props = {
    passwordRules: string;
} & ManageTwoFactorProps;

defineProps<Props>();
</script>

<template>
    <Head :title="t('settings.security.title')" />

    <section class="grid gap-4">
        <Heading
            :title="t('settings.security.password')"
            :description="t('settings.security.password_description')"
        />

        <Form
            v-slot="{ errors, processing }"
            v-bind="SecurityController.update.form()"
            :options="{
                preserveScroll: true,
            }"
            reset-on-success
            :reset-on-error="[
                'password',
                'password_confirmation',
                'current_password',
            ]"
            class="grid gap-4"
        >
            <FormField
                id="current_password"
                v-slot="field"
                :label="t('settings.security.current_password')"
                :error="errors.current_password"
            >
                <PasswordInput
                    v-bind="field"
                    name="current_password"
                    autocomplete="current-password"
                />
            </FormField>
            <FormField
                id="password"
                v-slot="field"
                :label="t('auth.reset_password.new_password')"
                :error="errors.password"
            >
                <PasswordInput
                    v-bind="field"
                    name="password"
                    autocomplete="new-password"
                    :passwordrules="passwordRules"
                />
            </FormField>
            <FormField
                id="password_confirmation"
                v-slot="field"
                :label="t('auth.password_again')"
                :error="errors.password_confirmation"
            >
                <PasswordInput
                    v-bind="field"
                    name="password_confirmation"
                    autocomplete="new-password"
                    :passwordrules="passwordRules"
                />
            </FormField>
            <Button
                class="justify-self-start"
                :disabled="processing"
                data-test="update-password-button"
            >
                {{ t('settings.save') }}
            </Button>
        </Form>
    </section>

    <ManageTwoFactor
        :can-manage-two-factor="canManageTwoFactor"
        :requires-confirmation="requiresConfirmation"
        :two-factor-enabled="twoFactorEnabled"
    />
</template>
