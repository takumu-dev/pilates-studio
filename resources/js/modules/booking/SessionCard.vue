<script setup lang="ts">
import { CalendarDays, MapPin, UserRound } from '@lucide/vue';
import { computed } from 'vue';
import SpotPicture from '@/components/SpotPicture.vue';
import { localDay } from '@/lib/localTime';
import { t } from '@/lib/texts';
import { sessionTime } from '@/modules/booking/describe';
import type { Location, Spot } from '@/modules/places/types';
import type { Session } from '@/modules/schedule/types';

const props = defineProps<{
    session: Session;
    location: Location;
    roomName: string;
    spot: Spot;
}>();

const rows = computed(() => [
    {
        icon: CalendarDays,
        name: localDay(props.session.startsAt, props.location.timeZone),
        text: sessionTime(props.session, props.location),
    },
    { icon: MapPin, name: props.location.name, text: props.roomName },
    {
        icon: UserRound,
        name: props.session.instructor,
        text: t('booking.instructor'),
    },
]);
</script>

<!-- The session and the spot of a booking. -->
<template>
    <section
        class="flex items-start justify-between gap-4 rounded-xl border bg-card p-4"
    >
        <div class="grid min-w-0 gap-4 wrap-anywhere">
            <h2 class="text-lg font-bold">{{ session.classType }}</h2>
            <div
                v-for="{ icon, name, text } in rows"
                :key="text"
                class="flex gap-3"
            >
                <component
                    :is="icon"
                    class="mt-0.5 size-5 shrink-0 text-primary"
                    aria-hidden="true"
                />
                <p class="min-w-0 text-md">
                    <span class="block text-base font-semibold">{{
                        name
                    }}</span>
                    <span class="text-muted-foreground">{{ text }}</span>
                </p>
            </div>
        </div>
        <figure class="grid w-20 shrink-0 justify-items-center gap-2">
            <SpotPicture
                :kind="spot.kind"
                :label="spot.label"
                selected
                class="h-32"
            />
            <figcaption class="text-center text-sm text-muted-foreground">
                <span class="sr-only">{{ `${spot.label}, ` }}</span>{{
                    t('booking.position', {
                        row: spot.row,
                        column: spot.column,
                    })
                }}
            </figcaption>
        </figure>
    </section>
</template>
