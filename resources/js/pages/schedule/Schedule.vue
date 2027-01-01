<script setup lang="ts">
import { Head, Link, router, useRemember } from '@inertiajs/vue3';
import {
    Ban,
    CalendarX,
    ChevronDown,
    ChevronRight,
    MapPin,
    X,
} from '@lucide/vue';
import type { Ref } from 'vue';
import { computed, nextTick, useTemplateRef, watch } from 'vue';
import DayTile from '@/components/DayTile.vue';
import EmptyState from '@/components/EmptyState.vue';
import PageTitle from '@/components/PageTitle.vue';
import PillSelect from '@/components/PillSelect.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { localDay, localTime } from '@/lib/localTime';
import { t } from '@/lib/texts';
import { useAccess } from '@/modules/people/useAccess';
import { timeZoneNames } from '@/modules/places/names';
import { instructorsOf } from '@/modules/schedule/filters';
import type {
    ClassType,
    Instructor,
    ScheduledSession,
    ScheduleLocation,
} from '@/modules/schedule/types';
import { schedule } from '@/routes';
import { create } from '@/routes/bookings';
import { create as createForMember } from '@/routes/member-bookings';
import { show as memberPage } from '@/routes/members';

type Props = {
    locations: ScheduleLocation[];
    /** Null when the studio has no location. */
    locationId: number | null;
    today: string | null;
    days: string[];
    day: string | null;
    classTypes: ClassType[];
    instructors: Instructor[];
    sessions: ScheduledSession[];
    /** The staff user chooses a session for this member. */
    member: { id: number; name: string } | null;
    /** The sessions in which this user, or the member, has a spot. */
    bookedSessionIds: number[];
};

defineOptions({
    layout: ({ member }: Props) => ({
        back: member
            ? {
                  title: t('booking.for_member.title'),
                  href: memberPage(member.id),
              }
            : undefined,
    }),
});

const props = defineProps<Props>();

const { can } = useAccess();

const bookingPage = (sessionId: number) =>
    props.member
        ? createForMember(sessionId, { query: { member: props.member.id } })
        : create(sessionId);

const location = computed(() =>
    props.locations.find(({ id }) => id === props.locationId),
);

type Filters = { classType: number | null; instructor: number | null };

/** They stay for a different day, and when the user comes back from a session. */
const filters = useRemember<Filters>(
    { classType: null, instructor: null },
    'schedule-filters',
) as Ref<Filters>;
const isFiltered = computed(
    () => filters.value.classType !== null || filters.value.instructor !== null,
);

function removeFilters() {
    filters.value = { classType: null, instructor: null };
}

const rows = computed(() =>
    props.sessions
        .filter(
            ({ session }) =>
                [null, session.classTypeId].includes(filters.value.classType) &&
                [null, session.instructorId].includes(filters.value.instructor),
        )
        .map((scheduled) => {
            const free = Math.max(0, scheduled.spots - scheduled.taken);

            const isOpen =
                !scheduled.session.isCancelled &&
                !scheduled.hasStarted &&
                free > 0;

            return {
                ...scheduled,
                free,
                isOpen,
                // A member can always look at an own spot.
                hasLink:
                    (props.member !== null || can('book_for_self')) &&
                    (isOpen ||
                        props.bookedSessionIds.includes(scheduled.session.id)),
            };
        }),
);

function changeLocation(event: Event) {
    removeFilters();
    router.get(
        schedule({
            query: {
                location: (event.target as HTMLSelectElement).value,
                day: props.day ?? undefined,
                member: props.member?.id,
            },
        }),
        {},
        { preserveState: true },
    );
}

const strip = useTemplateRef('strip');

// The chosen day can be outside the visible part of the row of days.
watch(
    () => props.day,
    () =>
        void nextTick(() =>
            strip.value
                ?.querySelector('[aria-current]')
                ?.scrollIntoView({ block: 'nearest', inline: 'center' }),
        ),
    { immediate: true },
);
</script>

<template>
    <Head :title="t('schedule.title')" />

    <div
        v-if="location && day"
        class="grid w-full max-w-3xl grid-cols-1 gap-4 pb-8"
    >
        <p v-if="member" class="font-semibold text-primary">
            {{
                t('booking.for_member.choose_session', {
                    name: member.name,
                })
            }}
        </p>
        <header class="grid gap-1.5">
            <div
                class="relative flex items-center gap-2 justify-self-start rounded-lg has-focus-visible:ring-[3px] has-focus-visible:ring-ring/50"
            >
                <MapPin class="size-6 text-primary" aria-hidden="true" />
                <PageTitle>{{ location.name }}</PageTitle>
                <template v-if="locations.length > 1">
                    <ChevronDown class="size-5" aria-hidden="true" />
                    <select
                        :value="location.id"
                        :aria-label="t('schedule.location')"
                        class="absolute inset-0 -my-1.5 cursor-pointer opacity-0"
                        @change="changeLocation"
                    >
                        <option
                            v-for="{ id, name } in locations"
                            :key="id"
                            :value="id"
                        >
                            {{ name }}
                        </option>
                    </select>
                </template>
            </div>
            <div class="flex flex-wrap items-baseline justify-between gap-x-4">
                <h2 class="font-semibold">{{ localDay(day, 'UTC') }}</h2>
                <p class="text-md text-muted-foreground">
                    {{
                        t('schedule.time_zone', {
                            zone: timeZoneNames[location.timeZone](),
                        })
                    }}
                </p>
            </div>
        </header>

        <nav
            ref="strip"
            :aria-label="t('schedule.days')"
            class="-mx-4 flex gap-2.5 overflow-x-auto px-4 py-1 lg:-mx-1 lg:px-1"
        >
            <DayTile
                v-for="tile in days"
                :key="tile"
                :day="tile"
                :chosen="tile === day"
                :href="
                    schedule({
                        query: {
                            location: location.id,
                            day: tile,
                            member: member?.id,
                        },
                    })
                "
                class="w-15 shrink-0"
            />
        </nav>

        <div class="flex gap-2.5">
            <PillSelect
                v-model="filters.classType"
                :label="t('schedule.class_type')"
                :options="classTypes"
                :all="t('schedule.all_class_types')"
                hide-label
                class="max-sm:flex-1"
            />
            <PillSelect
                v-model="filters.instructor"
                :label="t('schedule.instructor')"
                :options="instructorsOf(instructors, sessions)"
                :all="t('schedule.all_instructors')"
                hide-label
                class="max-sm:flex-1"
            />
        </div>

        <EmptyState
            v-if="rows.length === 0"
            :icon="CalendarX"
            :title="
                isFiltered ? t('schedule.no_match') : t('schedule.no_classes')
            "
            :text="
                isFiltered
                    ? t('schedule.no_match_text')
                    : t('schedule.choose_other_day')
            "
        >
            <Button v-if="isFiltered" variant="outline" @click="removeFilters">
                {{ t('schedule.remove_filters') }}
            </Button>
        </EmptyState>
        <ul v-else class="divide-y overflow-hidden rounded-xl border bg-card">
            <li
                v-for="{
                    session,
                    free,
                    isOpen,
                    hasLink,
                    hasStarted,
                    hasEnded,
                } in rows"
                :key="session.id"
            >
                <component
                    :is="hasLink ? Link : 'div'"
                    :href="hasLink ? bookingPage(session.id) : undefined"
                    class="flex items-center gap-4 p-4 outline-none focus-visible:ring-[3px] focus-visible:ring-ring focus-visible:ring-inset [a]:hover:bg-accent"
                    :class="{ 'text-muted-foreground': !isOpen }"
                >
                    <span class="flex w-14 shrink-0 flex-col tabular-nums">
                        <span class="text-lg font-bold">{{
                            localTime(session.startsAt, location.timeZone)
                        }}</span>
                        <span class="text-sm text-muted-foreground"
                            >–{{
                                localTime(session.endsAt, location.timeZone)
                            }}</span
                        >
                    </span>
                    <span class="flex min-w-0 flex-1 flex-col wrap-break-word">
                        <span class="font-bold">{{ session.classType }}</span>
                        <span class="text-md text-muted-foreground">{{
                            session.instructor
                        }}</span>
                    </span>
                    <Badge v-if="session.isCancelled" variant="destructive">
                        <X aria-hidden="true" />{{ t('schedule.cancelled') }}
                    </Badge>
                    <Badge v-else-if="hasEnded" variant="secondary">{{
                        t('schedule.ended')
                    }}</Badge>
                    <Badge v-else-if="hasStarted">{{
                        t('schedule.running')
                    }}</Badge>
                    <Badge v-else-if="free === 0" variant="secondary">
                        <Ban aria-hidden="true" />{{ t('schedule.full') }}
                    </Badge>
                    <template v-else>
                        <span
                            class="flex flex-col items-end leading-tight tabular-nums"
                        >
                            <span class="text-lg font-bold text-primary">{{
                                free
                            }}</span>
                            <span class="text-sm text-muted-foreground">{{
                                t('schedule.free')
                            }}</span>
                        </span>
                    </template>
                    <ChevronRight
                        v-if="hasLink"
                        class="-ml-2 size-5 text-primary"
                        aria-hidden="true"
                    />
                </component>
            </li>
        </ul>
    </div>
    <template v-else>
        <PageTitle>{{ t('schedule.title') }}</PageTitle>
        <p>{{ t('schedule.no_location') }}</p>
    </template>
</template>
