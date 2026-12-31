<script setup lang="ts">
import { TriangleAlert } from '@lucide/vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { t } from '@/lib/texts';
import { limitTime } from '@/modules/booking/describe';
import type { BookingTerms } from '@/modules/booking/types';
import type { Location } from '@/modules/places/types';

defineProps<{
    title: string;
    terms: BookingTerms;
    location: Location;
}>();
</script>

<!-- Before a booking after the time limit. -->
<template>
    <Alert variant="warning">
        <TriangleAlert aria-hidden="true" />
        <AlertTitle>{{ title }}</AlertTitle>
        <AlertDescription class="text-foreground">{{
            t('booking.late_text', {
                time: limitTime(terms.cancelUntil, location),
            })
        }}</AlertDescription>
    </Alert>
</template>
