<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import FormField from '@/components/FormField.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import SuccessAlert from '@/components/SuccessAlert.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/texts';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: () => ({ title: t('auth.log_in.title') }),
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();
</script>

<template>
    <Head :title="t('auth.log_in.title')" />

    <SuccessAlert v-if="status">{{ status }}</SuccessAlert>

    <Form
        v-slot="{ errors, processing }"
        v-bind="store.form()"
        :reset-on-success="['password']"
        class="grid gap-4"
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
                required
                autocomplete="email"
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
                name="password"
                required
                autocomplete="current-password"
            />
        </FormField>
        <div>
            <label for="remember" class="flex min-h-11 items-center gap-3">
                <Checkbox id="remember" name="remember" />
                {{ t('auth.log_in.remember') }}
            </label>
            <TextLink v-if="canResetPassword" :href="request()">
                {{ t('auth.log_in.forgot_password') }}
            </TextLink>
        </div>
        <Button type="submit" :disabled="processing" data-test="login-button">
            <Spinner v-if="processing" />
            {{ t('auth.log_in.title') }}
        </Button>
    </Form>

    <p class="mt-4 text-center">{{ t('auth.log_in.no_account') }}</p>
    <Button variant="outline" as-child>
        <Link :href="register()">{{ t('auth.register.title') }}</Link>
    </Button>
</template>
