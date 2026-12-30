<script setup lang="ts">
import { Form, Head, Link, setLayoutProps, usePage } from '@inertiajs/vue3';
import SuccessAlert from '@/components/SuccessAlert.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/texts';
import { login } from '@/routes';

const props = defineProps<{
    /** The link is real, but it is too old. */
    canRenew: boolean;
    isSent: boolean;
}>();

const page = usePage();

setLayoutProps({
    title: t('people.invitation.expired_title'),
    description: props.canRenew
        ? t('people.invitation.expired_text')
        : t('people.invitation.gone_text'),
});
</script>

<template>
    <Head :title="t('people.invitation.expired_title')" />

    <SuccessAlert v-if="isSent">{{
        t('people.invitation.renewed')
    }}</SuccessAlert>
    <Form
        v-else-if="canRenew"
        v-slot="{ processing }"
        :action="page.url"
        method="put"
        class="grid"
    >
        <Button type="submit" :disabled="processing">
            <Spinner v-if="processing" />
            {{ t('people.invitation.renew') }}
        </Button>
    </Form>
    <Button v-else as-child>
        <Link :href="login()">{{ t('auth.log_in.title') }}</Link>
    </Button>
</template>
