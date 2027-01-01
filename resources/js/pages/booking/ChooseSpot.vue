<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { dayOf, localDay } from '@/lib/localTime';
import { t } from '@/lib/texts';
import BookingColumns from '@/modules/booking/BookingColumns.vue';
import { closedReason } from '@/modules/booking/describe';
import SessionHeader from '@/modules/booking/SessionHeader.vue';
import SpotMap from '@/modules/booking/SpotMap.vue';
import SpotTakenAlert from '@/modules/booking/SpotTakenAlert.vue';
import type { Booking, BookingTerms } from '@/modules/booking/types';
import { creditsName } from '@/modules/credits/describe';
import { spotKindNames } from '@/modules/places/names';
import type { Room } from '@/modules/places/types';
import type { Session } from '@/modules/schedule/types';
import { schedule } from '@/routes';
import { index as bookings, review } from '@/routes/bookings';

type Props = {
    session: Session;
    hasStarted: boolean;
    room: Room;
    takenSpotIds: number[];
    ownBooking: Booking | null;
    terms: BookingTerms;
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

const free = computed(() =>
    props.room.spots.filter(({ id }) => !props.takenSpotIds.includes(id)),
);
const closed = computed(() =>
    closedReason(props.session, props.hasStarted, props.terms),
);

const chosenId = ref<number>();
const chosen = computed(() =>
    free.value.find(({ id }) => id === chosenId.value),
);
</script>

<template>
    <Head :title="t('booking.choose_spot')" />

    <BookingColumns>
        <SpotTakenAlert :text="t('booking.spot_taken_text')" />
        <SessionHeader :session="session" :room="room" :free="free.length" />
        <SpotMap
            v-model="chosenId"
            :room="room"
            :taken-spot-ids="takenSpotIds"
            :own-spot-id="ownBooking?.spot.id"
            :disabled="!!ownBooking || !!closed || !terms.credits"
        />

        <template #next>
            <template v-if="ownBooking">
                <div>
                    <h2 class="text-lg font-bold">
                        {{
                            t('booking.own_spot', {
                                spot: ownBooking.spot.label,
                            })
                        }}
                    </h2>
                    <p class="text-md text-muted-foreground">
                        {{ closed ?? t('booking.own_spot_help') }}
                    </p>
                </div>
                <Button as-child>
                    <Link :href="bookings()">{{
                        t('booking.see_bookings')
                    }}</Link>
                </Button>
            </template>
            <p v-else-if="closed" class="font-semibold">{{ closed }}</p>
            <div v-else-if="!terms.credits">
                <h2 class="text-lg font-bold">{{ t('booking.no_credit') }}</h2>
                <p class="mt-1 text-muted-foreground">
                    {{
                        t('booking.no_credit_text', {
                            location: room.location.name,
                            day: localDay(
                                session.startsAt,
                                room.location.timeZone,
                            ),
                        })
                    }}
                </p>
            </div>
            <template v-else>
                <div class="flex justify-between gap-4 text-md">
                    <div v-if="chosen" class="shrink-0">
                        <h2 class="text-lg font-bold">
                            {{ spotKindNames[chosen.kind]() }}
                            {{ chosen.label }}
                        </h2>
                        <p class="text-muted-foreground">
                            {{
                                t('booking.position', {
                                    row: chosen.row,
                                    column: chosen.column,
                                })
                            }}
                        </p>
                    </div>
                    <p v-else class="text-muted-foreground">
                        {{ t('booking.choose_help') }}
                    </p>
                    <p class="min-w-0 text-right wrap-anywhere">
                        <span class="block font-semibold">{{
                            t('booking.one_credit')
                        }}</span>
                        <span class="text-muted-foreground">{{
                            t('booking.credits_left', {
                                count: terms.credits.left,
                                product: creditsName(terms.credits),
                            })
                        }}</span>
                    </p>
                </div>
                <Button v-if="chosen" as-child>
                    <Link :href="review([session.id, chosen.id])">{{
                        t('booking.continue_with', { spot: chosen.label })
                    }}</Link>
                </Button>
                <Button v-else disabled>{{ t('booking.choose_first') }}</Button>
            </template>
        </template>
    </BookingColumns>
</template>
