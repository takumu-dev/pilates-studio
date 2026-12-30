<script setup lang="ts">
import { Form, Head, setLayoutProps } from '@inertiajs/vue3';
import { ref, watchEffect } from 'vue';
import CodeInput from '@/components/CodeInput.vue';
import FormField from '@/components/FormField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/texts';
import { store } from '@/routes/two-factor/login';

const usesRecoveryCode = ref(false);
const code = ref('');

watchEffect(() => {
    setLayoutProps(
        usesRecoveryCode.value
            ? {
                  title: t('auth.two_factor.recovery_title'),
                  description: t('auth.two_factor.recovery_description'),
              }
            : {
                  title: t('auth.two_factor.code_title'),
                  description: t('auth.two_factor.code_description'),
              },
    );
});

function toggleRecoveryCode(clearErrors: () => void) {
    usesRecoveryCode.value = !usesRecoveryCode.value;
    clearErrors();
    code.value = '';
}
</script>

<template>
    <Head :title="t('auth.two_factor.title')" />

    <Form
        v-slot="{ errors, processing, clearErrors }"
        v-bind="store.form()"
        class="grid gap-5"
        reset-on-error
        @error="code = ''"
    >
        <FormField
            v-if="usesRecoveryCode"
            id="recovery_code"
            v-slot="field"
            :label="t('auth.two_factor.recovery_code')"
            :error="errors.recovery_code"
        >
            <Input
                v-focus
                v-bind="field"
                name="recovery_code"
                type="text"
                autocomplete="off"
                required
            />
        </FormField>
        <FormField
            v-else
            id="otp"
            v-slot="field"
            :label="t('auth.two_factor.code')"
            :error="errors.code"
        >
            <input type="hidden" name="code" :value="code" />
            <CodeInput v-bind="field" v-model="code" />
        </FormField>
        <Button
            type="submit"
            :disabled="processing || (!usesRecoveryCode && code.length < 6)"
        >
            <Spinner v-if="processing" />
            {{ t('auth.log_in.title') }}
        </Button>
        <Button
            type="button"
            variant="ghost"
            @click="toggleRecoveryCode(clearErrors)"
        >
            {{
                usesRecoveryCode
                    ? t('auth.two_factor.use_code')
                    : t('auth.two_factor.use_recovery_code')
            }}
        </Button>
    </Form>
</template>
