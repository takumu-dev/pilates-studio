<script setup lang="ts">
import { Check, Clock } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { t } from '@/lib/texts';

defineProps<{
    isPaid: boolean;
}>();
</script>

<template>
    <Badge v-if="isPaid" variant="success">
        <Check aria-hidden="true" />{{ t('sales.invoice.paid') }}
    </Badge>
    <Badge v-else variant="warning">
        <Clock aria-hidden="true" />{{ t('sales.invoice.unpaid') }}
    </Badge>
</template>
