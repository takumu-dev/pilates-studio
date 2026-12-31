<script setup lang="ts">
import { CircleAlert, TriangleAlert } from '@lucide/vue';
import { nextTick, useTemplateRef, watch } from 'vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { localDay, localTime } from '@/lib/localTime';
import { t } from '@/lib/texts';
import type { Overlap } from '@/modules/schedule/types';

const props = defineProps<{
    overlaps: Overlap[];
    title: string;
    help: string;
    /** The time zone of the session that the user wants. The other session can be in a different one. */
    timeZone: string;
}>();

const list = useTemplateRef('list');

// The user pressed the button below the form, and this is above it.
watch(
    () => props.overlaps,
    () => void nextTick(() => list.value?.scrollIntoView({ block: 'nearest' })),
    { immediate: true },
);

function times({
    startsAt,
    endsAt,
}: {
    startsAt: string;
    endsAt: string;
}): string {
    return `${localTime(startsAt, props.timeZone)}–${localTime(endsAt, props.timeZone)}`;
}

function describe({ kind, other, otherRoom, otherLocation }: Overlap): string {
    const values = {
        instructor: other.instructor,
        class: other.classType,
        location: otherLocation,
        room: otherRoom,
        time: times(other),
    };

    return kind === 'instructor'
        ? t('schedule.overlaps.instructor', values)
        : t('schedule.overlaps.room', values);
}
</script>

<template>
    <div ref="list" class="grid scroll-m-4 gap-3">
        <Alert variant="destructive">
            <CircleAlert aria-hidden="true" />
            <AlertTitle>{{ title }}</AlertTitle>
            <AlertDescription>{{ help }}</AlertDescription>
        </Alert>
        <!-- A repeat can have many overlaps. The keyboard can move only a list that has the focus. -->
        <ul
            tabindex="0"
            :aria-label="title"
            class="max-h-96 divide-y overflow-y-auto rounded-xl border bg-card text-md"
        >
            <li
                v-for="overlap in overlaps"
                :key="`${overlap.time.startsAt} ${overlap.kind} ${overlap.other.id}`"
                class="flex gap-3 p-4"
            >
                <TriangleAlert
                    class="size-5 shrink-0 text-destructive"
                    aria-hidden="true"
                />
                <div class="min-w-0 wrap-anywhere">
                    <p class="font-semibold">
                        {{ localDay(overlap.time.startsAt, timeZone) }},
                        {{ times(overlap.time) }}
                    </p>
                    <p>{{ describe(overlap) }}</p>
                    <p class="text-sm text-muted-foreground">
                        {{
                            overlap.kind === 'instructor'
                                ? t('schedule.overlaps.instructor_overlaps')
                                : t('schedule.overlaps.room_overlaps')
                        }}
                    </p>
                </div>
            </li>
        </ul>
    </div>
</template>
