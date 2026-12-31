<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Check, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import PageTitle from '@/components/PageTitle.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { dayOf, localDay, localTime } from '@/lib/localTime';
import { t } from '@/lib/texts';
import { spotKindNames } from '@/modules/places/names';
import type { Room, Spot } from '@/modules/places/types';
import type { Session } from '@/modules/schedule/types';
import { schedule } from '@/routes';
import { store } from '@/routes/bookings';

type Props = {
    session: Session;
    hasStarted: boolean;
    room: Room;
    takenSpotIds: number[];
    ownSpotId: number | null;
    credits: number;
};

defineOptions({
    layout: ({ session, room: { location } }: Props) => ({
        back: {
            title: t('booking.choose_spot'),
            href: schedule({
                query: {
                    location: location.id,
                    day: dayOf(session.startsAt, location.timeZone),
                },
            }),
        },
    }),
});

const props = defineProps<Props>();

const timeZone = computed(() => props.room.location.timeZone);
const isTaken = (spot: Spot) => props.takenSpotIds.includes(spot.id);
const free = computed(
    () => props.room.spots.length - props.takenSpotIds.length,
);

/** Nobody can book a session that is cancelled or that already started. */
const closed = computed(() => {
    if (props.session.isCancelled) {
        return t('booking.refusals.session_cancelled');
    }

    return props.hasStarted ? t('booking.refusals.session_started') : undefined;
});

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

function state(spot: Spot): string {
    if (spot === own.value) {
        return t('booking.yours');
    }

    return isTaken(spot) ? t('booking.taken') : t('booking.free');
}

function description(spot: Spot): string {
    return t('booking.spot_description', {
        label: spot.label,
        kind: spotKindNames[spot.kind](),
        row: spot.row,
        column: spot.column,
        state: state(spot),
    });
}
</script>

<template>
    <Head :title="t('booking.choose_spot')" />

    <div class="flex w-full max-w-2xl flex-1 flex-col gap-4">
        <header class="flex items-start justify-between gap-4">
            <div class="min-w-0 wrap-break-word">
                <PageTitle>{{ session.classType }}</PageTitle>
                <p class="text-md text-muted-foreground">
                    {{ localDay(session.startsAt, timeZone) }}<br />
                    {{ localTime(session.startsAt, timeZone) }}–{{
                        localTime(session.endsAt, timeZone)
                    }}, {{ room.location.name }}, {{ room.name }}<br />
                    {{ session.instructor }}
                </p>
            </div>
            <Badge>{{ t('booking.free_count', { count: free }) }}</Badge>
        </header>

        <section
            :aria-label="t('places.room_map')"
            class="overflow-x-auto rounded-xl bg-floor p-3"
        >
            <p class="mb-3 text-center text-sm font-semibold text-wood-ink">
                {{ t('places.front_of_room') }}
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
                    class="flex flex-col items-center justify-center gap-1 rounded-lg border-[1.5px] border-input bg-card font-bold outline-none focus-visible:ring-[3px] focus-visible:ring-ring aria-pressed:border-primary aria-pressed:bg-primary aria-pressed:text-primary-foreground"
                    :class="{
                        'border-transparent bg-taken text-taken-ink':
                            isTaken(spot) && spot !== own,
                        'border-transparent text-muted-foreground':
                            own && !isTaken(spot),
                        'border-primary bg-primary text-primary-foreground':
                            spot === own,
                    }"
                    :style="{ gridRow: spot.row, gridColumn: spot.column }"
                    :aria-label="description(spot)"
                    :aria-pressed="spot === chosen"
                    :disabled="
                        isTaken(spot) ||
                        own !== undefined ||
                        closed !== undefined
                    "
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
            class="sticky bottom-0 -mx-4 mt-auto flex flex-col gap-3 border-t bg-card p-4 lg:mx-0 lg:rounded-t-xl lg:border-x"
        >
            <div class="flex justify-between gap-4 text-md">
                <p class="font-semibold">
                    <template v-if="own">{{
                        t('booking.own_spot', { spot: own.label })
                    }}</template>
                    <template v-else-if="chosen"
                        >{{ spotKindNames[chosen.kind]() }}
                        {{ chosen.label }}</template
                    >
                </p>
                <p class="text-muted-foreground">
                    {{ t('booking.credits_left', { count: credits }) }}
                </p>
            </div>
            <p v-if="closed" class="font-semibold">{{ closed }}</p>
            <Form
                v-else-if="!own"
                v-slot="{ processing }"
                v-bind="store.form(session.id)"
            >
                <input type="hidden" name="spot_id" :value="chosen?.id" />
                <input type="hidden" name="version" :value="session.version" />
                <Button
                    type="submit"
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
