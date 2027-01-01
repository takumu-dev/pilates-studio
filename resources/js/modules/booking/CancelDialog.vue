<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { TriangleAlert, Undo2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import StrongText from '@/components/StrongText.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { dayText, localDay } from '@/lib/localTime';
import { t } from '@/lib/texts';
import { clockTime, limitTime } from '@/modules/booking/describe';
import type { Booking } from '@/modules/booking/types';
import { cancel } from '@/routes/bookings';
import { cancel as cancelForMember } from '@/routes/member-bookings';

const props = defineProps<{
    booking: Booking;
    /** The first name, when the staff cancels for a member. */
    memberName?: string;
    /** The button that opened the dialog is not on the page after a cancel, so the focus needs a place. */
    afterCancel: () => void;
}>();

const isOpen = ref(false);
const form = useForm({ expects_credit: false });

const day = computed(() =>
    localDay(props.booking.session.startsAt, props.booking.location.timeZone),
);

const text = computed(() => {
    const { booking, memberName: name } = props;

    if (booking.isInTime) {
        const strong = t('booking.one_credit_returns');
        const values = {
            credit: strong,
            day: dayText(booking.credit.lastValidOn),
        };

        return {
            title: t('booking.cancel_question', {
                class: booking.session.classType,
            }),
            strong,
            result: name
                ? t('booking.for_member.cancel_in_time', { name, ...values })
                : t('booking.cancel_in_time', values),
        };
    }

    const strong = t('booking.one_credit_lost');
    const values = {
        credit: strong,
        time: limitTime(booking.cancelUntil, booking.location),
    };

    return {
        title: name
            ? t('booking.for_member.cancel_late', { name })
            : t('booking.cancel_late'),
        strong,
        result: name
            ? t('booking.for_member.cancel_late_text', values)
            : t('booking.cancel_late_text', values),
    };
});

const session = computed(() => {
    const { session, location, spot } = props.booking;
    const time = `${day.value}, ${clockTime(session.startsAt, location)}`;

    return t('booking.cancel_session', {
        // The late title does not say the class.
        time: props.booking.isInTime ? time : `${session.classType}, ${time}`,
        spot: spot.label,
    });
});

function save() {
    const { id, isInTime } = props.booking;
    form.expects_credit = isInTime;
    form.submit(props.memberName ? cancelForMember(id) : cancel(id), {
        preserveScroll: true,
        onSuccess: ({ flash }) => {
            // The time limit passed while the page was open: the dialog now says that the credit is lost.
            isOpen.value = flash.toast?.type === 'error' && isInTime;

            if (flash.toast?.type === 'success') {
                props.afterCancel();
            }
        },
    });
}
</script>

<template>
    <Dialog v-model:open="isOpen">
        <DialogTrigger as-child>
            <Button
                variant="outline"
                size="sm"
                :aria-label="
                    t('booking.cancel_of', {
                        class: booking.session.classType,
                        day,
                    })
                "
                >{{ t('booking.cancel') }}</Button
            >
        </DialogTrigger>
        <DialogContent
            :show-close-button="false"
            class="max-h-[calc(100svh-2rem)] overflow-y-auto max-sm:top-auto max-sm:bottom-0 max-sm:max-w-full max-sm:translate-y-0 max-sm:rounded-b-none"
        >
            <div class="grid gap-2 wrap-anywhere">
                <span
                    class="mb-1 grid size-12 place-items-center rounded-full"
                    :class="
                        booking.isInTime
                            ? 'bg-success-soft text-success'
                            : 'bg-destructive-soft text-destructive'
                    "
                >
                    <component
                        :is="booking.isInTime ? Undo2 : TriangleAlert"
                        class="size-6"
                        aria-hidden="true"
                    />
                </span>
                <DialogTitle class="text-lg font-bold">{{
                    text.title
                }}</DialogTitle>
                <DialogDescription
                    as="div"
                    class="grid gap-2 text-base text-foreground"
                >
                    <p>{{ session }}</p>
                    <p>
                        <StrongText :text="text.result" :strong="text.strong" />
                    </p>
                </DialogDescription>
            </div>
            <div class="grid gap-3">
                <Button
                    :variant="booking.isInTime ? 'default' : 'destructive'"
                    data-test="confirm-cancel"
                    :disabled="form.processing"
                    @click="save"
                >
                    <Spinner v-if="form.processing" />
                    {{
                        booking.isInTime
                            ? t('booking.cancel_booking')
                            : t('booking.cancel_and_lose')
                    }}
                </Button>
                <DialogClose as-child>
                    <Button variant="outline">{{
                        booking.isInTime || memberName
                            ? t('booking.do_not_cancel')
                            : t('booking.keep')
                    }}</Button>
                </DialogClose>
            </div>
        </DialogContent>
    </Dialog>
</template>
