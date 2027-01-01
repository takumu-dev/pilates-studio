<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarX, ChevronRight, X } from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import PageTitle from '@/components/PageTitle.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dayOf, localDay, localLongDay, localTime } from '@/lib/localTime';
import { t } from '@/lib/texts';
import type { OwnSession } from '@/modules/schedule/types';
import { index, show } from '@/routes/my-sessions';

const props = defineProps<{
    isOld: boolean;
    sessions: OwnSession[];
    nextPage: number | null;
}>();

/** Two locations can be in different time zones. The day is the day at the location. */
const days = computed(() => {
    const groups = new Map<string, OwnSession[]>();

    for (const own of props.sessions) {
        const day = dayOf(own.session.startsAt, own.location.timeZone);
        groups.set(day, [...(groups.get(day) ?? []), own]);
    }

    return groups;
});

/** An old session can be from a different year. */
const dayName = (day: string) =>
    props.isOld ? localDay(day, 'UTC') : localLongDay(day, 'UTC');
</script>

<template>
    <Head :title="t('booking.sessions.mine')" />

    <div class="grid gap-5 pb-8">
        <div class="flex flex-wrap items-center justify-between gap-x-4">
            <PageTitle>{{
                isOld ? t('booking.sessions.old') : t('booking.sessions.mine')
            }}</PageTitle>
            <Link
                :href="index({ query: { show: isOld ? undefined : 'old' } })"
                class="flex h-11 items-center rounded-lg font-semibold text-primary outline-none hover:underline focus-visible:ring-[3px] focus-visible:ring-ring"
                >{{
                    isOld
                        ? t('booking.sessions.next')
                        : t('booking.sessions.old')
                }}</Link
            >
        </div>

        <EmptyState
            v-if="sessions.length === 0"
            :icon="CalendarX"
            :title="
                isOld
                    ? t('booking.sessions.no_old')
                    : t('booking.sessions.no_next')
            "
            :text="
                isOld
                    ? t('booking.sessions.no_old_text')
                    : t('booking.sessions.no_next_text')
            "
        />
        <div
            v-else
            class="grid grid-cols-1 gap-x-8 gap-y-6 lg:grid-cols-2 lg:items-start"
        >
            <section
                v-for="[day, ownSessions] in days"
                :key="day"
                class="grid gap-3"
            >
                <h2 class="font-bold">{{ dayName(day) }}</h2>
                <ul class="divide-y overflow-hidden rounded-xl border bg-card">
                    <li
                        v-for="{
                            session,
                            location,
                            roomName,
                            spots,
                            taken,
                        } in ownSessions"
                        :key="session.id"
                    >
                        <Link
                            :href="show(session.id)"
                            class="flex items-center gap-4 p-4 outline-none hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring focus-visible:ring-inset"
                        >
                            <span
                                class="flex w-14 shrink-0 flex-col tabular-nums"
                            >
                                <span class="text-lg font-bold">{{
                                    localTime(
                                        session.startsAt,
                                        location.timeZone,
                                    )
                                }}</span>
                                <span class="text-sm text-muted-foreground"
                                    >–{{
                                        localTime(
                                            session.endsAt,
                                            location.timeZone,
                                        )
                                    }}</span
                                >
                            </span>
                            <span
                                class="flex min-w-0 flex-1 flex-col wrap-break-word"
                            >
                                <span class="font-semibold">{{
                                    session.classType
                                }}</span>
                                <span class="text-md text-muted-foreground">{{
                                    `${location.name}, ${roomName}`
                                }}</span>
                            </span>
                            <Badge
                                v-if="session.isCancelled"
                                variant="destructive"
                            >
                                <X aria-hidden="true" />{{
                                    t('booking.sessions.cancelled')
                                }}
                            </Badge>
                            <span
                                v-else
                                class="flex flex-col items-end leading-tight tabular-nums"
                            >
                                <span class="text-lg text-muted-foreground"
                                    ><strong
                                        class="font-bold text-foreground"
                                        >{{ taken }}</strong
                                    >{{ `/${spots}` }}</span
                                >
                                <span class="text-sm text-muted-foreground">{{
                                    t('booking.taken')
                                }}</span>
                            </span>
                            <ChevronRight
                                class="-ml-2 size-5 shrink-0 text-primary"
                                aria-hidden="true"
                            />
                        </Link>
                    </li>
                </ul>
            </section>
        </div>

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
