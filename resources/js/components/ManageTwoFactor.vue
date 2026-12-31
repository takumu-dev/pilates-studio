<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/texts';
import { useAccess } from '@/modules/people/useAccess';
import { store as renewCodes } from '@/routes/recovery-codes';
import { disable } from '@/routes/two-factor';
import { show as setUp } from '@/routes/two-factor-setup';

defineProps<{
    isEnabled: boolean;
}>();

const { needsTwoFactor } = useAccess();
</script>

<template>
    <section class="grid justify-items-start gap-4">
        <Heading
            :title="t('auth.two_factor.title')"
            :description="t('settings.two_factor.description')"
        />
        <template v-if="isEnabled">
            <p class="flex flex-wrap items-center gap-2 text-md">
                <Badge variant="success">
                    <Check aria-hidden="true" />{{
                        t('settings.two_factor.active')
                    }}
                </Badge>
                <template v-if="needsTwoFactor">{{
                    t('settings.two_factor.required')
                }}</template>
            </p>
            <Form
                v-if="!needsTwoFactor"
                v-slot="{ processing }"
                v-bind="disable.form()"
            >
                <Button
                    variant="outline"
                    type="submit"
                    :disabled="processing"
                    >{{ t('settings.two_factor.disable') }}</Button
                >
            </Form>
        </template>
        <Button v-else as-child>
            <Link :href="setUp()">{{ t('settings.two_factor.enable') }}</Link>
        </Button>
    </section>

    <section v-if="isEnabled" class="grid justify-items-start gap-4">
        <Heading
            :title="t('settings.recovery_codes.title')"
            :description="t('settings.recovery_codes.description')"
        />
        <Form v-slot="{ processing }" v-bind="renewCodes.form()">
            <Button variant="outline" type="submit" :disabled="processing">{{
                t('settings.recovery_codes.renew')
            }}</Button>
        </Form>
    </section>
</template>
