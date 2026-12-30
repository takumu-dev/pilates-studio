<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import FormField from '@/components/FormField.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/texts';
import { login } from '@/routes';
import { store } from '@/routes/register';

defineProps<{
    passwordRules: string;
}>();

defineOptions({
    layout: () => ({ title: t('auth.register.title') }),
});
</script>

<template>
    <Head :title="t('auth.register.title')" />

    <Form
        v-slot="{ errors, processing }"
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        class="grid gap-4"
    >
        <FormField
            id="name"
            v-slot="field"
            :label="t('auth.name')"
            :error="errors.name"
        >
            <Input
                v-focus
                v-bind="field"
                type="text"
                required
                autocomplete="name"
                name="name"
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
                required
                autocomplete="email"
                name="email"
            />
        </FormField>
        <FormField
            id="password"
            v-slot="field"
            :label="t('auth.password_label')"
            :error="errors.password"
        >
            <PasswordInput
                v-bind="field"
                required
                autocomplete="new-password"
                name="password"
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
                required
                autocomplete="new-password"
                name="password_confirmation"
                :passwordrules="passwordRules"
            />
        </FormField>
        <Button
            type="submit"
            :disabled="processing"
            data-test="register-user-button"
        >
            <Spinner v-if="processing" />
            {{ t('auth.register.title') }}
        </Button>
    </Form>

    <p class="mt-4 text-center">{{ t('auth.register.have_account') }}</p>
    <Button variant="outline" as-child>
        <Link :href="login()">{{ t('auth.log_in.title') }}</Link>
    </Button>
</template>
