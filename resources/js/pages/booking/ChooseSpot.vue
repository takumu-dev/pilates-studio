<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { Check, ChevronLeft, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { localDay, localTime } from '@/lib/localTime';
import { t } from '@/lib/texts';
import type { Room, Spot } from '@/modules/places/types';
import type { Session } from '@/modules/schedule/types';
import { schedule } from '@/routes';
import { store } from '@/routes/bookings';

const props = defineProps<{
    session: Session;
    room: Room;
    takenSpotIds: number[];
    ownSpotId: number | null;
    credits: number;
}>();

const timeZone = computed(() => props.room.location.timeZone);
const isTaken = (spot: Spot) => props.takenSpotIds.includes(spot.id);
const free = computed(
    () => props.room.spots.length - props.takenSpotIds.length,
);

const chosenId = ref<number>();
// A different member can take the chosen spot while the page is open.
const chosen = computed(() =>
    props.room.spots.find(
        (spot) => spot.id === chosenId.value && !isTaken(spot),
    ),
);
const own = computed(() =>
    props.room.spots.find((spot) => spot.id === props.ownSpotId),
);

function kind(spot: Spot): string {
    return spot.kind === 'reformer' ? t('booking.reformer') : t('booking.mat');
}

function state(spot: Spot): string {
    if (spot === own.value) {
        return t('booking.yours');
    }

    return isTaken(spot) ? t('booking.taken') : t('booking.free');
}

function description(spot: Spot): string {
    return t('booking.spot_description', {
        label: spot.label,
        kind: kind(spot),
        row: spot.row,
        column: spot.column,
        state: state(spot),
    });
}
</script>

<template>
    <Head :title="t('booking.choose_spot')" />

    <div class="mx-auto flex w-full max-w-2xl flex-1 flex-col gap-4 p-4">
        <Link
            :href="schedule()"
            class="flex items-center gap-1 self-start text-sm hover:underline"
        >
            <ChevronLeft class="size-4" aria-hidden="true" />
            {{ t('schedule.title') }}
        </Link>

        <header class="flex items-start justify-between gap-4">
            <div class="min-w-0 wrap-break-word">
                <h1 class="text-xl font-semibold tracking-tight">
                    {{ session.classType }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ localDay(session.startsAt, timeZone) }}<br />
                    {{ localTime(session.startsAt, timeZone) }}–{{
                        localTime(session.endsAt, timeZone)
                    }}, {{ room.location.name }}, {{ room.name }}<br />
                    {{ session.instructor }}
                </p>
            </div>
            <p
                class="shrink-0 rounded-full bg-secondary px-3 py-1 text-sm font-medium"
            >
                {{ t('booking.free_count', { count: free }) }}
            </p>
        </header>

        <section
            :aria-label="t('booking.room_map')"
            class="overflow-x-auto rounded-lg border bg-muted p-3"
        >
            <p class="mb-3 text-center text-sm">
                {{ t('booking.front_of_room') }}
            </p>
            <div
                class="grid gap-2"
                :style="{
                    gridTemplateColumns: `repeat(${room.columns}, minmax(3rem, 1fr))`,
                    gridTemplateRows: `repeat(${room.rows}, 5rem)`,
                }"
            >
                <button
                    v-for="spot in room.spots"
                    :key="spot.id"
                    type="button"
                    class="flex flex-col items-center justify-center gap-1 rounded-md border bg-background font-semibold outline-none focus-visible:ring-[3px] focus-visible:ring-ring aria-pressed:border-primary aria-pressed:bg-primary aria-pressed:text-primary-foreground"
                    :class="{
                        'border-dashed': isTaken(spot) && spot !== own,
                        'bg-transparent text-muted-foreground': own
                            ? spot !== own
                            : isTaken(spot),
                        'border-primary bg-primary text-primary-foreground':
                            spot === own,
                    }"
                    :style="{ gridRow: spot.row, gridColumn: spot.column }"
                    :aria-label="description(spot)"
                    :aria-pressed="spot === chosen"
                    :disabled="isTaken(spot) || own !== undefined"
                    @click="chosenId = spot.id"
                >
                    {{ spot.label }}
                    <span v-if="spot === own" class="text-xs">{{
                        t('booking.yours')
                    }}</span>
                    <X
                        v-else-if="isTaken(spot)"
                        class="size-4"
                        aria-hidden="true"
                    />
                    <Check
                        v-else-if="spot === chosen"
                        class="size-4"
                        aria-hidden="true"
                    />
                </button>
            </div>
        </section>

        <footer
            class="sticky bottom-0 mt-auto flex flex-col gap-3 border-t bg-background py-4"
        >
            <div class="flex justify-between gap-4 text-sm">
                <p class="font-medium">
                    <template v-if="own">{{
                        t('booking.own_spot', { spot: own.label })
                    }}</template>
                    <template v-else-if="chosen"
                        >{{ kind(chosen) }} {{ chosen.label }}</template
                    >
                </p>
                <p class="text-muted-foreground">
                    {{ t('booking.credits_left', { count: credits }) }}
                </p>
            </div>
            <Form
                v-if="!own"
                v-slot="{ processing }"
                v-bind="store.form(session.id)"
            >
                <input type="hidden" name="spot_id" :value="chosen?.id" />
                <Button
                    type="submit"
                    size="lg"
                    class="w-full"
                    :disabled="!chosen || credits === 0 || processing"
                >
                    <Spinner v-if="processing" />
                    <template v-if="credits === 0">{{
                        t('credits.refusals.no_credit')
                    }}</template>
                    <template v-else-if="chosen">{{
                        t('booking.book_spot', { spot: chosen.label })
                    }}</template>
                    <template v-else>{{ t('booking.choose_first') }}</template>
                </Button>
            </Form>
        </footer>
    </div>
</template>
