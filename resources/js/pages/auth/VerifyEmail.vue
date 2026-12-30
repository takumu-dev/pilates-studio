<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/texts';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

defineOptions({
    layout: () => ({
        title: t('auth.verify_email.title'),
        description: t('auth.verify_email.description'),
    }),
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head :title="t('auth.verify_email.title')" />

    <div
        v-if="status === 'verification-link-sent'"
        class="mb-4 text-center text-sm font-medium text-green-600"
    >
        {{ t('auth.verify_email.sent') }}
    </div>

    <Form
        v-slot="{ processing }"
        v-bind="send.form()"
        class="space-y-6 text-center"
    >
        <Button :disabled="processing" variant="secondary">
            <Spinner v-if="processing" />
            {{ t('auth.verify_email.send_again') }}
        </Button>

        <TextLink :href="logout()" as="button" class="mx-auto block text-sm">
            {{ t('layout.log_out') }}
        </TextLink>
    </Form>
</template>
