<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import FormField from '@/components/FormField.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/texts';
import { store } from '@/routes/password/confirm';

defineOptions({
    layout: () => ({
        title: t('auth.confirm_password.title'),
        description: t('auth.confirm_password.description'),
    }),
});
</script>

<template>
    <Head :title="t('auth.confirm_password.title')" />

    <Form
        v-slot="{ errors, processing }"
        v-bind="store.form()"
        reset-on-success
        class="grid gap-5"
    >
        <FormField
            id="password"
            v-slot="field"
            :label="t('auth.password_label')"
            :error="errors.password"
        >
            <PasswordInput
                v-bind="field"
                name="password"
                required
                autocomplete="current-password"
                autofocus
            />
        </FormField>
        <Button :disabled="processing" data-test="confirm-password-button">
            <Spinner v-if="processing" />
            {{ t('auth.confirm_password.confirm') }}
        </Button>
    </Form>
</template>
