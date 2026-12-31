<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';
import {
    Ban,
    CalendarCheck,
    Check,
    TriangleAlert,
    Undo2,
    X,
} from '@lucide/vue';
import { computed } from 'vue';
import type { BadgeVariants } from '@/components/ui/badge';
import { Badge } from '@/components/ui/badge';
import { t } from '@/lib/texts';
import type { Booking, BookingState } from '@/modules/booking/types';

const props = defineProps<{ booking: Booking }>();

type Look = {
    icon: LucideIcon;
    variant: BadgeVariants['variant'];
    name: () => string;
};

const looks: Record<BookingState, Look> = {
    booked: {
        icon: CalendarCheck,
        variant: 'default',
        name: () => t('booking.states.booked'),
    },
    cancelled_in_time: {
        icon: Undo2,
        variant: 'secondary',
        name: () => t('booking.states.cancelled_in_time'),
    },
    cancelled_late: {
        icon: TriangleAlert,
        variant: 'warning',
        name: () => t('booking.states.cancelled_late'),
    },
    cancelled_by_studio: {
        icon: Ban,
        variant: 'secondary',
        name: () => t('booking.states.cancelled_by_studio'),
    },
    attended: {
        icon: Check,
        variant: 'success',
        name: () => t('booking.states.attended'),
    },
    no_show: {
        icon: X,
        variant: 'destructive',
        name: () => t('booking.states.no_show'),
    },
};

/** The session ended, but nobody recorded who came. */
const ended: Look = {
    icon: CalendarCheck,
    variant: 'secondary',
    name: () => t('booking.states.ended'),
};

const look = computed(() =>
    props.booking.state === 'booked' && !props.booking.isNext
        ? ended
        : looks[props.booking.state],
);
</script>

<template>
    <Badge :variant="look.variant">
        <component :is="look.icon" aria-hidden="true" />{{ look.name() }}
    </Badge>
</template>
