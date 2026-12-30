<script setup lang="ts">
import { Form, Head, Link, router, setLayoutProps } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import CodeInput from '@/components/CodeInput.vue';
import FormField from '@/components/FormField.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/texts';
import { logout } from '@/routes';
import { edit as security } from '@/routes/security';
import { store } from '@/routes/two-factor-setup';

const props = defineProps<{
    qrCode: string;
    setupKey: string;
    isRequired: boolean;
}>();

const code = ref('');
/** Groups of four are easier to type. */
const groups = computed(() => props.setupKey.match(/.{1,4}/g)?.join(' '));

setLayoutProps({
    title: t('people.two_factor.title'),
    description: props.isRequired
        ? t('people.two_factor.required')
        : t('people.two_factor.optional'),
});
</script>

<template>
    <Head :title="t('people.two_factor.title')" />

    <section class="grid gap-3">
        <h2 class="font-semibold">{{ t('people.two_factor.scan') }}</h2>
        <!-- The server makes this image. It has no text from a user. -->
        <!-- eslint-disable vue/no-v-html -->
        <div
            aria-hidden="true"
            class="w-fit rounded-xl border bg-card p-3 [&>svg]:size-44"
            v-html="qrCode"
        />
        <!-- eslint-enable vue/no-v-html -->
        <p class="text-md text-muted-foreground">
            {{ t('people.two_factor.type_key') }}
            <span class="font-semibold text-foreground" data-test="key">{{
                groups
            }}</span>
        </p>
    </section>

    <Form
        v-slot="{ errors, processing }"
        v-bind="store.form()"
        error-bag="confirmTwoFactorAuthentication"
        class="grid gap-5"
        @error="code = ''"
    >
        <input type="hidden" name="code" :value="code" />
        <FormField
            id="otp"
            v-slot="field"
            :label="t('people.two_factor.type_code')"
            :error="errors.code"
        >
            <CodeInput v-bind="field" v-model="code" />
        </FormField>
        <Button type="submit" :disabled="processing || code.length < 6">
            <Spinner v-if="processing" />
            {{ t('people.two_factor.activate') }}
        </Button>
    </Form>
    <Button variant="ghost" as-child>
        <Link
            v-if="isRequired"
            :href="logout()"
            as="button"
            @click="router.flushAll()"
            >{{ t('layout.log_out') }}</Link
        >
        <Link v-else :href="security()">{{ t('layout.back') }}</Link>
    </Button>
</template>
