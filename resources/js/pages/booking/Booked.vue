<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import DoneHeader from '@/components/DoneHeader.vue';
import StrongText from '@/components/StrongText.vue';
import { Button } from '@/components/ui/button';
import { dayOf } from '@/lib/localTime';
import { t } from '@/lib/texts';
import { limitTime } from '@/modules/booking/describe';
import SessionCard from '@/modules/booking/SessionCard.vue';
import type { Booking } from '@/modules/booking/types';
import { schedule } from '@/routes';
import { index } from '@/routes/bookings';

const props = defineProps<{ booking: Booking }>();

const limit = computed(() =>
    limitTime(props.booking.cancelUntil, props.booking.location),
);
</script>

<template>
    <Head :title="t('booking.done')" />

    <div class="mx-auto grid w-full max-w-xl gap-5 pt-4 pb-6">
        <DoneHeader :title="t('booking.done')" />
        <SessionCard
            :session="booking.session"
            :location="booking.location"
            :room-name="booking.roomName"
            :spot="booking.spot"
        />
        <p>
            <StrongText
                v-if="booking.isInTime"
                :text="t('booking.cancel_until', { time: limit })"
                :strong="limit"
            />
            <template v-else>{{ t('booking.returns_no_more') }}</template>
        </p>
        <div class="grid gap-3 sm:grid-cols-2">
            <Button as-child>
                <Link :href="index()">{{ t('booking.see_bookings') }}</Link>
            </Button>
            <Button variant="outline" as-child>
                <Link
                    :href="
                        schedule({
                            query: {
                                location: booking.location.id,
                                day: dayOf(
                                    booking.session.startsAt,
                                    booking.location.timeZone,
                                ),
                            },
                        })
                    "
                    >{{ t('booking.to_schedule') }}</Link
                >
            </Button>
        </div>
    </div>
</template>
