<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import FormField from '@/components/FormField.vue';
import SuccessAlert from '@/components/SuccessAlert.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/texts';
import { login } from '@/routes';
import { email } from '@/routes/password';

defineOptions({
    layout: () => ({
        title: t('auth.forgot_password.title'),
        description: t('auth.forgot_password.description'),
    }),
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head :title="t('auth.forgot_password.title')" />

    <SuccessAlert v-if="status">{{ status }}</SuccessAlert>

    <Form
        v-slot="{ errors, processing }"
        v-bind="email.form()"
        class="grid gap-5"
    >
        <FormField
            id="email"
            v-slot="field"
            :label="t('auth.email')"
            :error="errors.email"
        >
            <Input
                v-focus
                v-bind="field"
                type="email"
                name="email"
                autocomplete="off"
            />
        </FormField>
        <Button
            :disabled="processing"
            data-test="email-password-reset-link-button"
        >
            <Spinner v-if="processing" />
            {{ t('auth.forgot_password.send') }}
        </Button>
    </Form>

    <TextLink :href="login()" class="justify-self-center">{{
        t('auth.forgot_password.back')
    }}</TextLink>
</template>
