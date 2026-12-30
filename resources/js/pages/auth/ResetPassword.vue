<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import FormField from '@/components/FormField.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/texts';
import { update } from '@/routes/password';

defineOptions({
    layout: () => ({ title: t('auth.reset_password.title') }),
});

defineProps<{
    token: string;
    email: string;
    passwordRules: string;
}>();
</script>

<template>
    <Head :title="t('auth.reset_password.title')" />

    <Form
        v-slot="{ errors, processing }"
        v-bind="update.form()"
        :transform="(data) => ({ ...data, token, email })"
        :reset-on-success="['password', 'password_confirmation']"
        class="grid gap-4"
    >
        <div class="rounded-lg bg-muted px-4 py-3">
            <p class="text-sm text-muted-foreground">{{ t('auth.email') }}</p>
            <p class="wrap-anywhere">{{ email }}</p>
        </div>
        <InputError :message="errors.email" />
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
                autofocus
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
            type="submit"
            :disabled="processing"
            data-test="reset-password-button"
        >
            <Spinner v-if="processing" />
            {{ t('auth.reset_password.save') }}
        </Button>
    </Form>
</template>
