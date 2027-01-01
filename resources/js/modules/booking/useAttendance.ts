import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useNewVersion } from '@/composables/useNewVersion';
import type { Attendance } from '@/modules/booking/types';
import { update } from '@/routes/attendance';

/**
 * Each tap is a record. The page shows it at once, and sends the records one after the other: in
 * this way the last tap for a member is always the last one on the server. When the server refuses a
 * record, or there is no connection, the page shows the saved state again.
 */
export function useAttendance(saved: () => Attendance[]) {
    const waiting = ref<{ id: number; attended: boolean }[]>([]);

    useNewVersion(() => waiting.value.length === 0);

    const bookings = computed(() =>
        saved().map((booking): Attendance => {
            const last = waiting.value.findLast(({ id }) => id === booking.id);

            return last
                ? { ...booking, state: last.attended ? 'attended' : 'no_show' }
                : booking;
        }),
    );

    function record(id: number, attended: boolean) {
        waiting.value.push({ id, attended });

        if (waiting.value.length === 1) {
            sendNext();
        }
    }

    function sendNext() {
        const next = waiting.value[0];

        if (!next) {
            return;
        }

        router.put(
            update(next.id),
            { attended: next.attended },
            {
                // A normal visit stops when the user opens a different page.
                async: true,
                preserveScroll: true,
                preserveState: true,
                onFinish: ({ cancelled }) => {
                    // The back button of the browser stops the request, so send it again.
                    if (!cancelled) {
                        waiting.value.shift();
                    }

                    sendNext();
                },
            },
        );
    }

    return { bookings, record };
}
