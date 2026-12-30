<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import { localDay, localTime } from '@/lib/localTime';
import { t } from '@/lib/texts';
import type { Location } from '@/modules/places/types';
import type { Session } from '@/modules/schedule/types';
import { create } from '@/routes/bookings';

const props = defineProps<{
    location: Location | null;
    sessions: Session[];
}>();

type Row = { id: number; start: string; end: string; session: Session };

const days = computed(() => {
    const rows = new Map<string, Row[]>();

    if (props.location === null) {
        return rows;
    }

    const { timeZone } = props.location;

    for (const session of props.sessions) {
        const day = localDay(session.startsAt, timeZone);

        rows.set(day, [
            ...(rows.get(day) ?? []),
            {
                id: session.id,
                start: localTime(session.startsAt, timeZone),
                end: localTime(session.endsAt, timeZone),
                session,
            },
        ]);
    }

    return rows;
});
</script>

<template>
    <Head :title="t('schedule.title')" />

    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6 p-4">
        <header>
            <h1 class="text-xl font-semibold tracking-tight">
                {{ t('schedule.title') }}
            </h1>
            <p v-if="location" class="text-sm text-muted-foreground">
                {{ location.name }}
            </p>
        </header>

        <p v-if="sessions.length === 0">{{ t('schedule.empty') }}</p>

        <section
            v-for="[day, rows] in days"
            :key="day"
            class="flex flex-col gap-2"
        >
            <h2 class="font-medium">{{ day }}</h2>
            <ul class="divide-y rounded-lg border">
                <li v-for="{ id, start, end, session } in rows" :key="id">
                    <Link
                        :href="create(id)"
                        class="flex items-center gap-4 p-4 hover:bg-accent"
                    >
                        <span class="flex flex-col tabular-nums">
                            <span class="font-semibold">{{ start }}</span>
                            <span class="text-sm text-muted-foreground"
                                >–{{ end }}</span
                            >
                        </span>
                        <span class="flex min-w-0 flex-1 flex-col">
                            <span class="font-medium">{{
                                session.classType
                            }}</span>
                            <span class="text-sm text-muted-foreground">{{
                                session.instructor
                            }}</span>
                        </span>
                        <ChevronRight class="size-4" aria-hidden="true" />
                    </Link>
                </li>
            </ul>
        </section>
    </div>
</template>
