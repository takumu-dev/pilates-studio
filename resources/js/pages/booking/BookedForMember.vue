<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import DoneHeader from '@/components/DoneHeader.vue';
import SpotPicture from '@/components/SpotPicture.vue';
import { Button } from '@/components/ui/button';
import { firstName } from '@/lib/firstName';
import { dayOf } from '@/lib/localTime';
import { t } from '@/lib/texts';
import { startTime } from '@/modules/booking/describe';
import type { Booking } from '@/modules/booking/types';
import type { Member } from '@/modules/people/types';
import DetailRows from '@/modules/sales/DetailRows.vue';
import { schedule } from '@/routes';
import { show as memberPage } from '@/routes/members';

const props = defineProps<{
    booking: Booking;
    member: Member;
}>();

const name = computed(() => firstName(props.member.name));
const title = computed(() =>
    t('booking.for_member.done', {
        spot: props.booking.spot.label,
        name: name.value,
    }),
);
const rows = computed(() => {
    const { session, location, spot, credit } = props.booking;

    return [
        { name: t('booking.for_member.class'), value: session.classType },
        {
            name: t('booking.for_member.time'),
            value: startTime(session, location),
        },
        {
            name: t('booking.for_member.spot'),
            value: `${location.name}, ${spot.label}`,
        },
        {
            name: t('booking.for_member.credits_after'),
            value: t('booking.for_member.left', { count: credit.left }),
        },
    ];
});
</script>

<template>
    <Head :title="title" />

    <div class="mx-auto grid w-full max-w-xl gap-5 pt-2">
        <DoneHeader :title="title" />
        <div
            class="flex items-center gap-5 rounded-xl border bg-card px-4 py-1"
        >
            <DetailRows :rows="rows" class="min-w-0 flex-1" />
            <SpotPicture
                :kind="booking.spot.kind"
                :label="booking.spot.label"
                selected
                class="h-32 shrink-0 max-sm:hidden"
            />
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            <Button as-child>
                <Link
                    :href="
                        schedule({
                            query: {
                                member: member.id,
                                location: booking.location.id,
                                day: dayOf(
                                    booking.session.startsAt,
                                    booking.location.timeZone,
                                ),
                            },
                        })
                    "
                    >{{ t('booking.for_member.book_other') }}</Link
                >
            </Button>
            <Button variant="outline" as-child>
                <Link :href="memberPage(member.id)">{{
                    t('booking.for_member.open_member', { name })
                }}</Link>
            </Button>
        </div>
    </div>
</template>
