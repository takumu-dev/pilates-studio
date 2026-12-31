<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/texts';

defineProps<{
    hasConsent: boolean;
    processing: boolean;
}>();

defineOptions({ inheritAttrs: false });
</script>

<template>
    <div class="grid gap-2">
        <Button
            v-bind="$attrs"
            type="submit"
            :disabled="!hasConsent || processing"
        >
            <Spinner v-if="processing" />
            <slot />
        </Button>
        <p v-if="!hasConsent" class="text-center text-sm text-muted-foreground">
            {{ t('people.consent.help') }}
        </p>
    </div>
</template>
