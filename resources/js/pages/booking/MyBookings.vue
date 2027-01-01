<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarX } from '@lucide/vue';
import { computed, useTemplateRef } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import PageTitle from '@/components/PageTitle.vue';
import { Button } from '@/components/ui/button';
import {
    dayOf,
    localShortDay,
    localTime,
    monthName,
    weekday,
} from '@/lib/localTime';
import { t } from '@/lib/texts';
import CancelDialog from '@/modules/booking/CancelDialog.vue';
import { clockTime, sessionTime } from '@/modules/booking/describe';
import StateBadge from '@/modules/booking/StateBadge.vue';
import type { Booking } from '@/modules/booking/types';
import { schedule } from '@/routes';
import { index } from '@/routes/bookings';

const props = defineProps<{
    isOld: boolean;
    bookings: Booking[];
    nextPage: number | null;
}>();

const tabs = computed(() => [
    { title: t('booking.next'), href: index(), isCurrent: !props.isOld },
    {
        title: t('booking.old'),
        href: index({ query: { show: 'old' } }),
        isCurrent: props.isOld,
    },
]);

/** What happened to the credit, or what a cancel does with it. */
function creditText(booking: Booking): string | undefined {
    switch (booking.state) {
        case 'cancelled_in_time':
        case 'cancelled_by_studio':
            return t('booking.credit_returned');
        case 'cancelled_late':
        case 'no_show':
            return t('booking.credit_lost');
        case 'attended':
            return undefined;
        case 'booked':
            return booking.isNext ? nextText(booking) : undefined;
    }
}

function nextText({ canCancel, isInTime, cancelUntil, location }: Booking) {
    if (!canCancel) {
        return t('booking.running');
    }

    return isInTime
        ? t('booking.returns_until', {
              time: `${localShortDay(cancelUntil, location.timeZone)}, ${localTime(cancelUntil, location.timeZone)}`,
          })
        : t('booking.returns_no_more');
}

const rows = computed(() =>
    props.bookings.map((booking) => {
        const { session, location } = booking;
        const day = dayOf(session.startsAt, location.timeZone);
        return {
            booking,
            weekday: weekday(day, 'short'),
            number: Number(day.slice(8)),
            month: monthName(day),
            time: props.isOld
                ? clockTime(session.startsAt, location)
                : sessionTime(session, location),
            credit: creditText(booking),
        };
    }),
);

const title = useTemplateRef<HTMLElement>('title');
</script>

<template>
    <Head :title="t('booking.my_bookings')" />

    <div class="grid gap-4 pb-8">
        <div ref="title" tabindex="-1" class="outline-none">
            <PageTitle>{{ t('booking.my_bookings') }}</PageTitle>
        </div>

        <nav
            :aria-label="t('booking.my_bookings')"
            class="grid grid-cols-2 gap-1 rounded-full bg-muted p-1 sm:w-full sm:max-w-md"
        >
            <Link
                v-for="tab in tabs"
                :key="tab.title"
                :href="tab.href"
                :aria-current="tab.isCurrent ? 'page' : undefined"
                class="grid h-11 place-items-center rounded-full font-semibold text-muted-foreground outline-none focus-visible:ring-[3px] focus-visible:ring-ring aria-[current]:bg-card aria-[current]:text-primary aria-[current]:shadow-sm"
                >{{ tab.title }}</Link
            >
        </nav>

        <EmptyState
            v-if="rows.length === 0"
            :icon="CalendarX"
            :title="isOld ? t('booking.no_old') : t('booking.no_next')"
            :text="isOld ? t('booking.no_old_text') : t('booking.no_next_text')"
        >
            <Button v-if="!isOld" as-child>
                <Link :href="schedule()">{{ t('booking.see_schedule') }}</Link>
            </Button>
        </EmptyState>
        <ul v-else class="divide-y rounded-xl border bg-card">
            <li
                v-for="{
                    booking,
                    weekday: name,
                    number,
                    month,
                    time,
                    credit,
                } in rows"
                :key="booking.id"
                class="flex gap-4 p-4"
            >
                <p
                    class="flex w-12 shrink-0 flex-col items-center text-sm text-muted-foreground"
                >
                    <span>{{ name }}</span>
                    <strong
                        class="text-xl leading-tight font-bold text-foreground"
                        >{{ number }}</strong
                    >
                    <span>{{ month }}</span>
                </p>
                <div
                    class="flex min-w-0 flex-1 flex-col items-start gap-x-4 gap-y-3 sm:flex-row sm:justify-between"
                >
                    <div class="grid min-w-0 justify-items-start wrap-anywhere">
                        <h2 class="font-bold">
                            {{
                                `${booking.session.classType} · ${booking.spot.label}`
                            }}
                        </h2>
                        <p class="text-md text-muted-foreground">
                            {{ time }}, {{ booking.location.name }}
                            <template v-if="!isOld"
                                ><br />{{
                                    booking.session.instructor
                                }}</template
                            >
                        </p>
                        <StateBadge :booking="booking" class="mt-2" />
                        <p v-if="credit" class="mt-2 text-sm">{{ credit }}</p>
                    </div>
                    <CancelDialog
                        v-if="booking.canCancel"
                        :booking="booking"
                        :after-cancel="() => title?.focus()"
                    />
                </div>
            </li>
        </ul>

        <Button
            v-if="nextPage"
            variant="outline"
            class="justify-self-start"
            as-child
        >
            <Link
                :href="
                    index({
                        query: {
                            show: isOld ? 'old' : undefined,
                            page: nextPage,
                        },
                    })
                "
                >{{ isOld ? t('booking.older') : t('booking.later') }}</Link
            >
        </Button>
    </div>
</template>
