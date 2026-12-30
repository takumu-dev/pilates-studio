<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import SuccessAlert from '@/components/SuccessAlert.vue';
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

    <SuccessAlert v-if="status === 'verification-link-sent'">
        {{ t('auth.verify_email.sent') }}
    </SuccessAlert>

    <Form v-slot="{ processing }" v-bind="send.form()" class="grid">
        <Button :disabled="processing">
            <Spinner v-if="processing" />
            {{ t('auth.verify_email.send_again') }}
        </Button>
    </Form>
    <TextLink :href="logout()" as="button" class="justify-self-center">
        {{ t('layout.log_out') }}
    </TextLink>
</template>
