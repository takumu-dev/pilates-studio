<script setup lang="ts">
import { Head, router, usePoll } from '@inertiajs/vue3';
import { Ban, Info, UsersRound } from '@lucide/vue';
import { computed, watch } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import PageTitle from '@/components/PageTitle.vue';
import SpotPicture from '@/components/SpotPicture.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { useNewVersion } from '@/composables/useNewVersion';
import { dayOf, localDate, localTime, weekday } from '@/lib/localTime';
import { t } from '@/lib/texts';
import AttendanceList from '@/modules/booking/AttendanceList.vue';
import { sessionTime } from '@/modules/booking/describe';
import SpotMap from '@/modules/booking/SpotMap.vue';
import type { Attendance } from '@/modules/booking/types';
import type { Room } from '@/modules/places/types';
import type { Session } from '@/modules/schedule/types';
import { index as mySessions } from '@/routes/my-sessions';

type Props = {
    session: Session;
    hasStarted: boolean;
    room: Room;
    bookings: Attendance[];
};

defineOptions({
    layout: ({ hasStarted }: Props) => ({
        back: {
            title: hasStarted
                ? t('booking.attendance.title')
                : t('booking.attendance.participants'),
            href: mySessions(),
        },
    }),
});

const props = defineProps<Props>();

const timeZone = computed(() => props.room.location.timeZone);
const day = computed(() => {
    const { startsAt } = props.session;

    return `${weekday(dayOf(startsAt, timeZone.value), 'short')}, ${localDate(startsAt, timeZone.value)}`;
});

// An instructor can open the page before the class. At the start, the page then changes by itself.
const { stop } = usePoll(
    30_000,
    {
        only: ['session', 'hasStarted', 'room', 'bookings'],
        // The user did not ask for this request, so it gives no message. The next one tries again.
        onNetworkError: () => false,
        onHttpException: ({ status }) => {
            // The session has a different instructor now.
            if (status === 404) {
                router.visit(mySessions());
            }

            return false;
        },
    },
    { autoStart: !props.hasStarted },
);
useNewVersion(() => !props.hasStarted);
watch(
    () => props.hasStarted,
    (hasStarted) => {
        if (hasStarted) {
            stop();
        }
    },
);
</script>

<template>
    <Head :title="session.classType" />

    <div
        class="grid grid-cols-1 gap-x-8 gap-y-5 pb-8 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)] lg:items-start"
    >
        <header class="wrap-anywhere lg:col-span-2">
            <div class="flex flex-wrap items-center gap-3">
                <PageTitle>{{ session.classType }}</PageTitle>
                <Badge v-if="session.isCancelled" variant="secondary">
                    <Ban aria-hidden="true" />{{
                        t('booking.sessions.cancelled')
                    }}
                </Badge>
            </div>
            <p class="mt-0.5 text-md text-muted-foreground">
                {{ `${day} · ${sessionTime(session, room.location)}` }}<br />
                {{ `${room.location.name}, ${room.name}` }}
            </p>
        </header>

        <AttendanceList
            v-if="hasStarted && !session.isCancelled"
            :bookings="bookings"
        />
        <div v-else class="grid gap-4">
            <Alert v-if="!session.isCancelled">
                <Info aria-hidden="true" />
                <AlertTitle>{{
                    t('booking.attendance.opens_at', {
                        time: localTime(session.startsAt, timeZone),
                    })
                }}</AlertTitle>
                <AlertDescription>{{
                    t('booking.attendance.opens_at_text')
                }}</AlertDescription>
            </Alert>
            <EmptyState
                v-if="bookings.length === 0"
                :icon="UsersRound"
                :title="t('booking.attendance.nobody')"
            />
            <section v-else class="grid gap-3">
                <h2 class="text-lg font-bold">
                    {{
                        t('schedule.taken_of', {
                            taken: bookings.length,
                            spots: room.spots.length,
                        })
                    }}
                </h2>
                <ul class="divide-y rounded-xl border bg-card">
                    <li
                        v-for="{ id, memberName, spot } in bookings"
                        :key="id"
                        class="flex items-center gap-3.5 p-3.5"
                    >
                        <SpotPicture :kind="spot.kind" class="h-13 shrink-0" />
                        <span
                            class="min-w-0 flex-1 font-semibold wrap-anywhere"
                            >{{ memberName }}</span
                        >
                        <span class="shrink-0 text-muted-foreground">{{
                            spot.label
                        }}</span>
                    </li>
                </ul>
            </section>
        </div>

        <SpotMap
            view-only
            :room="room"
            :taken-spot-ids="bookings.map(({ spot }) => spot.id)"
            class="max-lg:hidden"
        />
    </div>
</template>
