<script setup lang="ts">
import { Check, UsersRound, X } from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import SpotPicture from '@/components/SpotPicture.vue';
import StrongText from '@/components/StrongText.vue';
import { t } from '@/lib/texts';
import type { Attendance } from '@/modules/booking/types';
import { useAttendance } from '@/modules/booking/useAttendance';
import { spotKindNames } from '@/modules/places/names';

const props = defineProps<{ bookings: Attendance[] }>();

const { bookings: shown, record } = useAttendance(() => props.bookings);

const isRecorded = ({ state }: Attendance) => state !== 'booked';
/** Only what the server has, so the instructor can close the page when the count is right. */
const count = computed(() =>
    t('booking.attendance.progress_count', {
        recorded: props.bookings.filter(isRecorded).length,
        bookings: props.bookings.length,
    }),
);

const choices = computed(() => [
    {
        state: 'attended',
        label: t('booking.attendance.attended'),
        icon: Check,
        look: 'has-checked:bg-success',
    },
    {
        state: 'no_show',
        label: t('booking.attendance.no_show'),
        icon: X,
        look: 'has-checked:bg-destructive',
    },
]);

function spotText(booking: Attendance): string {
    const spot = `${spotKindNames[booking.spot.kind]()} ${booking.spot.label}`;

    return isRecorded(booking)
        ? spot
        : `${spot} · ${t('booking.attendance.not_recorded')}`;
}
</script>

<!-- Who came. Each choice is saved at once. -->
<template>
    <EmptyState
        v-if="shown.length === 0"
        :icon="UsersRound"
        :title="t('booking.attendance.nobody')"
    />
    <div v-else class="grid gap-3">
        <p role="status">
            <StrongText
                :text="t('booking.attendance.progress', { progress: count })"
                :strong="count"
            />
        </p>
        <ul class="divide-y rounded-xl border bg-card">
            <li v-for="booking in shown" :key="booking.id">
                <fieldset
                    class="grid gap-x-4 gap-y-2.5 p-3 sm:grid-cols-[minmax(0,1fr)_17rem] sm:items-center sm:px-4"
                >
                    <legend class="sr-only">{{ booking.memberName }}</legend>
                    <div class="flex min-w-0 items-center gap-3.5">
                        <SpotPicture
                            :kind="booking.spot.kind"
                            class="h-13 shrink-0"
                        />
                        <div class="min-w-0 wrap-anywhere">
                            <p class="font-semibold" aria-hidden="true">
                                {{ booking.memberName }}
                            </p>
                            <p class="text-md text-muted-foreground">
                                {{ spotText(booking) }}
                            </p>
                        </div>
                    </div>
                    <div
                        class="grid grid-cols-2 gap-1 rounded-full bg-muted p-1"
                    >
                        <label
                            v-for="{ state, label, icon, look } in choices"
                            :key="state"
                            class="relative flex h-11 cursor-pointer items-center justify-center gap-1.5 rounded-full px-2 text-md font-semibold has-checked:text-primary-foreground has-focus-visible:ring-[3px] has-focus-visible:ring-ring"
                            :class="look"
                        >
                            <input
                                type="radio"
                                :name="`attendance-${booking.id}`"
                                :checked="booking.state === state"
                                class="absolute inset-0 cursor-pointer appearance-none rounded-full outline-none"
                                @change="
                                    record(booking.id, state === 'attended')
                                "
                            />
                            <component
                                :is="icon"
                                class="size-4.5"
                                aria-hidden="true"
                            />
                            {{ label }}
                        </label>
                    </div>
                </fieldset>
            </li>
        </ul>
    </div>
</template>
