<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { CircleAlert } from '@lucide/vue';
import { computed } from 'vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { t } from '@/lib/texts';

defineProps<{ text: string }>();

const page = usePage();
const spot = computed(() => page.flash.takenSpot);
</script>

<!-- A different member was faster. -->
<template>
    <Alert v-if="spot" variant="destructive">
        <CircleAlert aria-hidden="true" />
        <AlertTitle>{{ t('booking.spot_taken', { spot }) }}</AlertTitle>
        <AlertDescription class="text-foreground">{{ text }}</AlertDescription>
    </Alert>
</template>
