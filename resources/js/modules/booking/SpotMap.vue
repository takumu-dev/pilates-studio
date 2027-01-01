<script setup lang="ts">
import { Check, X } from '@lucide/vue';
import SpotPicture from '@/components/SpotPicture.vue';
import { t } from '@/lib/texts';
import { spotKindNames } from '@/modules/places/names';
import type { Room, Spot } from '@/modules/places/types';

const props = defineProps<{
    room: Room;
    takenSpotIds: number[];
    /** The spot that the member of this page has. */
    ownSpotId?: number;
    /** Nobody can choose a spot. */
    disabled?: boolean;
    /** The page shows who has a spot, and is not for a booking. */
    viewOnly?: boolean;
}>();

const chosenId = defineModel<number>();

const isTaken = (spot: Spot) => props.takenSpotIds.includes(spot.id);
const isOwn = (spot: Spot) => spot.id === props.ownSpotId;
const isChosen = (spot: Spot) => spot.id === chosenId.value;

function description(spot: Spot): string {
    const taken = isTaken(spot) ? t('booking.taken') : t('booking.free');

    return t('booking.spot_description', {
        label: spot.label,
        kind: spotKindNames[spot.kind](),
        row: spot.row,
        column: spot.column,
        state: isOwn(spot) ? t('booking.yours') : taken,
    });
}
</script>

<template>
    <div class="grid gap-3">
        <section
            :aria-label="t('places.room_map')"
            class="overflow-x-auto rounded-xl bg-floor px-3 pt-2.5 pb-3 lg:p-6"
        >
            <p
                class="pb-2 text-center text-sm font-semibold text-wood-ink lg:pb-4"
            >
                {{ t('places.front_of_room') }}
            </p>
            <div
                class="mx-auto grid gap-2 lg:gap-4"
                :style="{
                    gridTemplateColumns: `repeat(${room.columns}, minmax(2.75rem, 1fr))`,
                    gridTemplateRows: `repeat(${room.rows}, auto)`,
                    maxWidth: `${room.columns * 7.5}rem`,
                }"
            >
                <button
                    v-for="spot in room.spots"
                    :key="spot.id"
                    type="button"
                    class="grid place-items-center rounded-lg outline-none focus-visible:ring-[3px] focus-visible:ring-ring"
                    :style="{ gridRow: spot.row, gridColumn: spot.column }"
                    :aria-label="description(spot)"
                    :aria-pressed="isChosen(spot)"
                    :disabled="disabled || viewOnly || isTaken(spot)"
                    @click="chosenId = spot.id"
                >
                    <SpotPicture
                        :kind="spot.kind"
                        :label="spot.label"
                        :selected="isChosen(spot) || isOwn(spot)"
                        :taken="isTaken(spot)"
                        class="h-28 w-full lg:h-34"
                    />
                </button>
            </div>
        </section>
        <ul
            class="flex flex-wrap justify-center gap-x-4 gap-y-1 text-sm"
            :aria-label="t('booking.legend.title')"
        >
            <li v-if="!viewOnly" class="flex items-center gap-1.5">
                <Check class="size-4 text-primary" aria-hidden="true" />{{
                    ownSpotId === undefined
                        ? t('booking.legend.chosen')
                        : t('booking.legend.yours')
                }}
            </li>
            <li class="flex items-center gap-1.5">
                <span
                    class="size-3.5 rounded-[3px] border-[1.5px] border-input bg-card"
                    aria-hidden="true"
                />{{ t('booking.legend.free') }}
            </li>
            <li class="flex items-center gap-1.5">
                <X class="size-4 text-taken-ink" aria-hidden="true" />{{
                    t('booking.legend.taken')
                }}
            </li>
        </ul>
    </div>
</template>
