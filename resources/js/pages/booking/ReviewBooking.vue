<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ArrowRight, Undo2 } from '@lucide/vue';
import { computed } from 'vue';
import StrongText from '@/components/StrongText.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { dayText } from '@/lib/localTime';
import { t } from '@/lib/texts';
import BookingColumns from '@/modules/booking/BookingColumns.vue';
import { limitTime } from '@/modules/booking/describe';
import LateAlert from '@/modules/booking/LateAlert.vue';
import SessionCard from '@/modules/booking/SessionCard.vue';
import type { BookingTerms } from '@/modules/booking/types';
import { creditsName } from '@/modules/credits/describe';
import type { MemberCredits } from '@/modules/credits/types';
import type { Room, Spot } from '@/modules/places/types';
import type { Session } from '@/modules/schedule/types';
import { create, store } from '@/routes/bookings';

type Props = {
    session: Session;
    room: Room;
    spot: Spot;
    terms: BookingTerms & { credits: MemberCredits };
};

defineOptions({
    layout: ({ session }: Props) => ({
        back: { title: t('booking.review'), href: create(session.id) },
    }),
});

const props = defineProps<Props>();

const credits = computed(() => props.terms.credits);
const limit = computed(() =>
    limitTime(props.terms.cancelUntil, props.room.location),
);
</script>

<template>
    <Head :title="t('booking.review')" />

    <BookingColumns>
        <h1 class="sr-only">{{ t('booking.review') }}</h1>
        <SessionCard
            :session="session"
            :location="room.location"
            :room-name="room.name"
            :spot="spot"
        />
        <section class="grid gap-3 rounded-xl border bg-card p-4">
            <div>
                <h2 class="text-lg font-bold">
                    {{ t('booking.credit_used') }}
                </h2>
                <p class="wrap-anywhere">
                    <StrongText
                        :text="
                            t('booking.credit_from', {
                                product: creditsName(credits),
                            })
                        "
                        :strong="creditsName(credits)"
                    />
                </p>
            </div>
            <dl class="grid grid-cols-2 gap-3">
                <div class="rounded-lg bg-muted px-3 py-2.5">
                    <dt class="text-sm text-muted-foreground">
                        {{ t('booking.valid_until') }}
                    </dt>
                    <dd class="font-semibold">
                        {{ dayText(credits.lastValidOn) }}
                    </dd>
                </div>
                <div class="rounded-lg bg-muted px-3 py-2.5">
                    <dt class="text-sm text-muted-foreground">
                        {{ t('booking.credits_after') }}
                    </dt>
                    <dd class="font-semibold">
                        <span class="sr-only">{{
                            t('booking.credits_change', {
                                before: credits.left,
                                after: credits.left - 1,
                            })
                        }}</span>
                        <span
                            class="flex items-center gap-1.5"
                            aria-hidden="true"
                        >
                            {{ credits.left }}
                            <ArrowRight class="size-4" />
                            {{ credits.left - 1 }}
                        </span>
                    </dd>
                </div>
            </dl>
        </section>

        <template #next>
            <p v-if="terms.isInTime" class="flex gap-3 text-md">
                <Undo2
                    class="mt-0.5 size-5 shrink-0 text-primary"
                    aria-hidden="true"
                />
                <StrongText
                    :text="t('booking.cancel_until', { time: limit })"
                    :strong="limit"
                />
            </p>
            <LateAlert
                v-else
                :title="t('booking.late')"
                :terms="terms"
                :location="room.location"
            />
            <Form v-slot="{ processing }" v-bind="store.form(session.id)">
                <input type="hidden" name="spot_id" :value="spot.id" />
                <input type="hidden" name="version" :value="session.version" />
                <input
                    type="hidden"
                    name="cancel_hours"
                    :value="terms.cancelHours"
                />
                <input
                    type="hidden"
                    name="saw_in_time"
                    :value="terms.isInTime ? 1 : 0"
                />
                <Button type="submit" class="w-full" :disabled="processing">
                    <Spinner v-if="processing" />
                    {{
                        terms.isInTime
                            ? t('booking.book_spot', { spot: spot.label })
                            : t('booking.book_anyway', { spot: spot.label })
                    }}
                </Button>
            </Form>
        </template>
    </BookingColumns>
</template>
