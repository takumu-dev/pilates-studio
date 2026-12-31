<script setup lang="ts">
import { computed, useTemplateRef } from 'vue';
import { t } from '@/lib/texts';
import CancelDialog from '@/modules/booking/CancelDialog.vue';
import { startTime } from '@/modules/booking/describe';
import type { Booking } from '@/modules/booking/types';
import { useAccess } from '@/modules/people/useAccess';

const props = defineProps<{
    bookings: Booking[];
    /** The first name of the member. */
    memberName: string;
}>();

const { ownLocationIds } = useAccess();

const rows = computed(() =>
    props.bookings.map((booking) => ({
        booking,
        time: `${startTime(booking.session, booking.location)} · ${booking.location.name}`,
        // An owner has all locations.
        canCancel:
            booking.canCancel &&
            (ownLocationIds.value.length === 0 ||
                ownLocationIds.value.includes(booking.location.id)),
    })),
);
const title = useTemplateRef<HTMLElement>('title');
</script>

<!-- The staff sees the bookings of a member, and cancels at the own locations. -->
<template>
    <section class="grid gap-3">
        <h2 ref="title" tabindex="-1" class="text-lg font-bold outline-none">
            {{ t('booking.for_member.next') }}
        </h2>
        <p v-if="rows.length === 0">{{ t('booking.for_member.no_next') }}</p>
        <ul v-else class="divide-y rounded-xl border bg-card">
            <li
                v-for="{ booking, time, canCancel } in rows"
                :key="booking.id"
                class="flex items-center justify-between gap-3 px-4 py-3"
            >
                <div class="min-w-0 wrap-anywhere">
                    <h3 class="font-semibold">
                        {{
                            `${booking.session.classType} · ${booking.spot.label}`
                        }}
                    </h3>
                    <p class="text-md text-muted-foreground">{{ time }}</p>
                </div>
                <CancelDialog
                    v-if="canCancel"
                    :booking="booking"
                    :member-name="memberName"
                    :after-cancel="() => title?.focus()"
                />
            </li>
        </ul>
    </section>
</template>
