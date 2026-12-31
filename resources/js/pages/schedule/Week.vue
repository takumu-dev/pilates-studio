<script setup lang="ts">
import { Head, Link, router, useRemember } from '@inertiajs/vue3';
import {
    Ban,
    CalendarPlus,
    ChevronLeft,
    ChevronRight,
    CircleCheck,
    Clock,
    Plus,
} from '@lucide/vue';
import type { Ref } from 'vue';
import { computed } from 'vue';
import DayTile from '@/components/DayTile.vue';
import EmptyState from '@/components/EmptyState.vue';
import PageTitle from '@/components/PageTitle.vue';
import PillSelect from '@/components/PillSelect.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    addDays,
    dayOf,
    localDate,
    localDay,
    localShortDay,
    localTime,
    weekday,
} from '@/lib/localTime';
import { t } from '@/lib/texts';
import type { RoomSummary } from '@/modules/places/types';
import { instructorsOf } from '@/modules/schedule/filters';
import type {
    Instructor,
    ScheduledSession,
    ScheduleLocation,
} from '@/modules/schedule/types';
import { schedule } from '@/routes';
import { create, show } from '@/routes/sessions';

const props = defineProps<{
    locations: ScheduleLocation[];
    /** Null when the user has no location. */
    locationId: number | null;
    today: string | null;
    /** From Monday to Sunday. */
    days: string[];
    /** A phone shows only this day. */
    day: string | null;
    rooms: RoomSummary[];
    instructors: Instructor[];
    sessions: ScheduledSession[];
}>();

const location = computed(() =>
    props.locations.find(({ id }) => id === props.locationId),
);

type Filters = { room: number | null; instructor: number | null };

/** They stay for a different week, and when the user comes back from a session. */
const filters = useRemember<Filters>(
    { room: null, instructor: null },
    'week-filters',
) as Ref<Filters>;
const chosenLocation = computed({
    get: () => props.locationId,
    set: (id) => {
        filters.value = { room: null, instructor: null };
        router.get(
            schedule({
                query: {
                    location: id ?? undefined,
                    day: props.day ?? undefined,
                },
            }),
            {},
            { preserveState: true },
        );
    },
});

function hrefOf(day: string) {
    return schedule({
        query: { location: props.locationId ?? undefined, day },
    });
}

const week = computed(() =>
    props.days.map((day) => ({
        day,
        sessions: props.sessions.filter(
            ({ session }) =>
                location.value &&
                dayOf(session.startsAt, location.value.timeZone) === day &&
                [null, session.roomId].includes(filters.value.room) &&
                [null, session.instructorId].includes(filters.value.instructor),
        ),
    })),
);
/** For example "28 Des–3 Jan 2027". */
const weekName = computed(() => {
    const [monday = '', sunday = ''] = [props.days[0], props.days[6]];

    return `${localShortDay(monday, 'UTC')}–${localDate(sunday, 'UTC')}`;
});
const chosen = computed(() => week.value.find(({ day }) => day === props.day));

/** For example "Rab, hari ini". */
function dayName(day: string): string {
    return day === props.today
        ? t('schedule.day_is_today', { day: weekday(day, 'short') })
        : weekday(day, 'short');
}

/** For example "Ayu" for "Ayu Lestari": a column of the week is narrow. */
function firstName(name: string): string {
    return name.split(' ')[0] ?? name;
}

function state({
    session,
    spots,
    taken,
    hasStarted,
    hasEnded,
}: ScheduledSession) {
    if (session.isCancelled) {
        return { icon: Ban, text: t('schedule.cancelled') };
    }

    if (hasStarted && !hasEnded) {
        return {
            icon: Clock,
            text: t('schedule.running_taken', { taken, spots }),
        };
    }

    return spots > 0 && taken >= spots
        ? { icon: CircleCheck, text: t('schedule.full') }
        : { icon: null, text: t('schedule.taken', { taken, spots }) };
}
</script>

<template>
    <Head :title="t('schedule.title')" />

    <div class="grid grid-cols-1 gap-4 lg:gap-5">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <PageTitle>{{ t('schedule.title') }}</PageTitle>
            <Button v-if="location" as-child>
                <Link
                    :href="
                        create({
                            query: {
                                location: location.id,
                                day: day ?? undefined,
                            },
                        })
                    "
                >
                    <Plus aria-hidden="true" />{{ t('schedule.new_class') }}
                </Link>
            </Button>
        </header>

        <p v-if="!location || !day || !today">
            {{ t('schedule.no_location') }}
        </p>
        <template v-else>
            <div class="flex flex-wrap items-center gap-2.5">
                <div
                    class="flex h-12 items-center rounded-full border bg-card px-1 max-sm:flex-1"
                >
                    <Button variant="ghost" size="icon" as-child>
                        <Link
                            :href="hrefOf(addDays(day, -7))"
                            preserve-state
                            preserve-scroll
                            :aria-label="t('schedule.previous_week')"
                            ><ChevronLeft aria-hidden="true"
                        /></Link>
                    </Button>
                    <span
                        class="flex-1 text-center text-md font-semibold max-sm:-mx-1.5 max-sm:text-sm sm:px-1"
                        >{{ weekName }}</span
                    >
                    <Button variant="ghost" size="icon" as-child>
                        <Link
                            :href="hrefOf(addDays(day, 7))"
                            preserve-state
                            preserve-scroll
                            :aria-label="t('schedule.next_week')"
                            ><ChevronRight aria-hidden="true"
                        /></Link>
                    </Button>
                </div>
                <Button variant="outline" as-child>
                    <Link
                        :href="hrefOf(today)"
                        preserve-state
                        preserve-scroll
                        >{{ t('schedule.today') }}</Link
                    >
                </Button>
                <div
                    class="flex gap-2.5 max-lg:-mx-4 max-lg:w-screen max-lg:overflow-x-auto max-lg:px-4 max-lg:py-1 max-lg:*:shrink-0 md:max-lg:mx-0 md:max-lg:w-full md:max-lg:px-1 lg:ml-auto lg:flex-wrap lg:justify-end"
                >
                    <PillSelect
                        v-if="locations.length > 1"
                        v-model="chosenLocation"
                        :label="t('schedule.location')"
                        :options="locations"
                    />
                    <PillSelect
                        v-model="filters.room"
                        :label="t('schedule.room')"
                        :options="rooms"
                        :all="t('schedule.all')"
                    />
                    <PillSelect
                        v-model="filters.instructor"
                        :label="t('schedule.instructor')"
                        :options="instructorsOf(instructors, sessions)"
                        :all="t('schedule.all')"
                    />
                </div>
            </div>

            <EmptyState
                v-if="sessions.length === 0"
                :icon="CalendarPlus"
                :title="t('schedule.empty_week')"
                :text="t('schedule.empty_week_text')"
                class="max-lg:hidden"
            >
                <Button as-child>
                    <Link
                        :href="
                            create({ query: { location: location.id, day } })
                        "
                        >{{ t('schedule.new_class') }}</Link
                    >
                </Button>
            </EmptyState>
            <!-- A computer shows the full week. -->
            <div
                v-else
                class="hidden min-h-96 grid-cols-7 divide-x overflow-hidden rounded-xl border bg-card lg:grid"
            >
                <section
                    v-for="{ day: weekDay, sessions: daySessions } in week"
                    :key="weekDay"
                    :aria-label="localDay(weekDay, 'UTC')"
                    class="flex min-w-0 flex-col"
                >
                    <h2
                        class="border-b py-2.5 text-center leading-tight"
                        :class="
                            weekDay === today
                                ? 'bg-primary text-primary-foreground'
                                : 'bg-muted'
                        "
                    >
                        <span class="block text-xs font-medium">{{
                            dayName(weekDay)
                        }}</span>
                        <span class="text-lg font-bold">{{
                            Number(weekDay.slice(8))
                        }}</span>
                    </h2>
                    <p
                        v-if="daySessions.length === 0"
                        class="px-2 py-8 text-center text-xs text-muted-foreground"
                    >
                        {{ t('schedule.no_sessions') }}
                    </p>
                    <ul v-else class="grid gap-1.5 p-1.5">
                        <li
                            v-for="scheduled in daySessions"
                            :key="scheduled.session.id"
                        >
                            <Link
                                :href="show(scheduled.session.id)"
                                class="grid rounded-lg border px-2.5 py-2 wrap-break-word outline-none hover:border-primary focus-visible:ring-[3px] focus-visible:ring-ring"
                                :class="{
                                    'border-dashed border-input text-muted-foreground':
                                        scheduled.session.isCancelled,
                                    'border-transparent bg-muted text-muted-foreground':
                                        !scheduled.session.isCancelled &&
                                        scheduled.hasEnded,
                                    'border-primary':
                                        !scheduled.session.isCancelled &&
                                        scheduled.hasStarted &&
                                        !scheduled.hasEnded,
                                }"
                            >
                                <span class="font-bold tabular-nums">{{
                                    localTime(
                                        scheduled.session.startsAt,
                                        location.timeZone,
                                    )
                                }}</span>
                                <span
                                    class="text-md leading-tight font-semibold"
                                    :class="{
                                        'line-through':
                                            scheduled.session.isCancelled,
                                    }"
                                    >{{ scheduled.session.classType }}</span
                                >
                                <span class="text-xs text-muted-foreground">{{
                                    firstName(scheduled.session.instructor)
                                }}</span>
                                <span
                                    class="mt-0.5 flex items-center gap-1 text-xs font-semibold"
                                >
                                    <component
                                        :is="state(scheduled).icon"
                                        v-if="state(scheduled).icon"
                                        class="size-3.5 shrink-0"
                                        aria-hidden="true"
                                    />
                                    {{ state(scheduled).text }}
                                </span>
                            </Link>
                        </li>
                    </ul>
                </section>
            </div>

            <!-- A phone and a tablet show one day. -->
            <div class="grid gap-4 lg:hidden">
                <nav
                    :aria-label="t('schedule.days')"
                    class="grid grid-cols-7 gap-0.5"
                >
                    <DayTile
                        v-for="tile in days"
                        :key="tile"
                        :day="tile"
                        :chosen="tile === day"
                        :href="hrefOf(tile)"
                    />
                </nav>
                <h2 class="font-semibold">{{ localDay(day, 'UTC') }}</h2>
                <EmptyState
                    v-if="!chosen?.sessions.length"
                    :icon="CalendarPlus"
                    :title="t('schedule.no_sessions_yet')"
                    :text="t('schedule.add_for_day')"
                />
                <ul
                    v-else
                    class="divide-y overflow-hidden rounded-xl border bg-card"
                >
                    <li
                        v-for="{
                            session,
                            taken,
                            spots,
                            hasStarted,
                            hasEnded,
                        } in chosen.sessions"
                        :key="session.id"
                    >
                        <Link
                            :href="show(session.id)"
                            class="flex items-center gap-4 p-4 outline-none hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring focus-visible:ring-inset"
                            :class="{
                                'text-muted-foreground':
                                    session.isCancelled || hasEnded,
                            }"
                        >
                            <span
                                class="w-14 shrink-0 text-lg font-bold tabular-nums"
                                >{{
                                    localTime(
                                        session.startsAt,
                                        location.timeZone,
                                    )
                                }}</span
                            >
                            <span
                                class="flex min-w-0 flex-1 flex-col wrap-break-word"
                            >
                                <span class="font-semibold">{{
                                    session.classType
                                }}</span>
                                <span class="text-md text-muted-foreground">{{
                                    firstName(session.instructor)
                                }}</span>
                            </span>
                            <Badge
                                v-if="session.isCancelled"
                                variant="secondary"
                            >
                                <Ban aria-hidden="true" />{{
                                    t('schedule.cancelled')
                                }}
                            </Badge>
                            <template v-else>
                                <Badge v-if="hasStarted && !hasEnded">
                                    <Clock aria-hidden="true" />{{
                                        t('schedule.running')
                                    }}
                                </Badge>
                                <span class="tabular-nums">
                                    <b>{{ taken }}</b><span
                                        class="text-muted-foreground"
                                        >{{ `/${spots}` }}</span
                                    >
                                </span>
                            </template>
                            <ChevronRight
                                class="-ml-2 size-5 shrink-0 text-primary"
                                aria-hidden="true"
                            />
                        </Link>
                    </li>
                </ul>
            </div>
        </template>
    </div>
</template>
