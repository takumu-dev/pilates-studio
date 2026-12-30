<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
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
    >
        <div class="space-y-6">
            <div class="grid gap-2">
                <Label for="password">{{ t('auth.password_label') }}</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    class="mt-1 block w-full"
                    required
                    autocomplete="current-password"
                    autofocus
                />

                <InputError :message="errors.password" />
            </div>

            <div class="flex items-center">
                <Button
                    class="w-full"
                    :disabled="processing"
                    data-test="confirm-password-button"
                >
                    <Spinner v-if="processing" />
                    {{ t('auth.confirm_password.confirm') }}
                </Button>
            </div>
        </div>
    </Form>
</template>
