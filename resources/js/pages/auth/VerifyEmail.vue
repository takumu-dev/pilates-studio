<script setup lang="ts">
import { Form, Head, Link, setLayoutProps, usePage } from '@inertiajs/vue3';
import { Mail } from '@lucide/vue';
import SuccessAlert from '@/components/SuccessAlert.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/texts';
import { schedule } from '@/routes';
import { send } from '@/routes/verification';

defineProps<{
    status?: string;
}>();

const page = usePage();

setLayoutProps({
    icon: Mail,
    title: t('auth.verify_email.title'),
    description: t('auth.verify_email.description', {
        email: page.props.auth.user.email,
    }),
});
</script>

<template>
    <Head :title="t('auth.verify_email.title')" />

    <p class="text-muted-foreground">{{ t('auth.verify_email.until_then') }}</p>
    <SuccessAlert v-if="status === 'verification-link-sent'">
        {{ t('auth.verify_email.sent') }}
    </SuccessAlert>
    <Button as-child>
        <Link :href="schedule()">{{
            t('auth.verify_email.see_schedule')
        }}</Link>
    </Button>
    <Form v-slot="{ processing }" v-bind="send.form()" class="grid">
        <Button type="submit" variant="outline" :disabled="processing">
            <Spinner v-if="processing" />
            {{ t('auth.verify_email.send_again') }}
        </Button>
    </Form>
</template>
