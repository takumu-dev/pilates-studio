<script setup lang="ts">
import { Form, Head, Link, router } from '@inertiajs/vue3';
import { ArrowRight, Pencil, Search, TriangleAlert } from '@lucide/vue';
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import FormField from '@/components/FormField.vue';
import PersonAvatar from '@/components/PersonAvatar.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { firstName } from '@/lib/firstName';
import { dayOf, dayText, localDay } from '@/lib/localTime';
import { t } from '@/lib/texts';
import BookingColumns from '@/modules/booking/BookingColumns.vue';
import { closedReason, limitTime } from '@/modules/booking/describe';
import LateAlert from '@/modules/booking/LateAlert.vue';
import SessionHeader from '@/modules/booking/SessionHeader.vue';
import SpotMap from '@/modules/booking/SpotMap.vue';
import SpotTakenAlert from '@/modules/booking/SpotTakenAlert.vue';
import type { Booking, BookingTerms } from '@/modules/booking/types';
import { creditsName } from '@/modules/credits/describe';
import type { Member } from '@/modules/people/types';
import { spotKindNames } from '@/modules/places/names';
import type { Room } from '@/modules/places/types';
import type { Session } from '@/modules/schedule/types';
import { schedule } from '@/routes';
import { create, store } from '@/routes/member-bookings';
import { create as sell } from '@/routes/sales';
import { show as sessionPage } from '@/routes/sessions';

type Props = {
    session: Session;
    hasStarted: boolean;
    room: Room;
    takenSpotIds: number[];
    member: Member | null;
    /** The booking that the member already has in this session. */
    memberBooking: Booking | null;
    terms: BookingTerms;
    search: string;
    found: Member[];
};

defineOptions({
    layout: ({ session, room: { location }, member }: Props) => ({
        back: {
            title: t('booking.for_member.title'),
            href: member
                ? schedule({
                      query: {
                          member: member.id,
                          location: location.id,
                          day: dayOf(session.startsAt, location.timeZone),
                      },
                  })
                : sessionPage(session.id),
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
const spotName = computed(() =>
    chosen.value
        ? `${spotKindNames[chosen.value.kind]()} ${chosen.value.label}`
        : undefined,
);
const name = computed(() => firstName(props.member?.name ?? ''));

const isSearching = ref(props.member === null);
const text = ref(props.search);
let timer: number | undefined;

function changeMember() {
    text.value = '';
    isSearching.value = true;
    void nextTick(() => document.getElementById('search')?.focus());
}

watch(text, (search) => {
    window.clearTimeout(timer);
    timer = window.setTimeout(() => {
        router.get(
            create.url(props.session.id),
            {
                ...(props.member ? { member: props.member.id } : {}),
                ...(search.trim() ? { search } : {}),
            },
            {
                only: ['search', 'found'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }, 250);
});
// The user went to the next step. A late search must not come back to this one.
onBeforeUnmount(
    router.on('start', () => {
        window.clearTimeout(timer);
    }),
);
</script>

<template>
    <Head :title="t('booking.for_member.title')" />

    <BookingColumns>
        <SpotTakenAlert
            :text="t('booking.for_member.spot_taken_text', { name })"
        />
        <SessionHeader
            :session="session"
            :room="room"
            :free="free.length"
            has-room
        />
        <SpotMap
            v-model="chosenId"
            :room="room"
            :taken-spot-ids="takenSpotIds"
            :own-spot-id="memberBooking?.spot.id"
            :disabled="!!memberBooking || !!closed"
        />

        <template #next>
            <p v-if="closed" class="font-semibold">{{ closed }}</p>
            <template v-else>
                <h2 class="text-lg font-bold">
                    {{
                        spotName
                            ? t('booking.for_member.spot_for', {
                                  spot: spotName,
                              })
                            : t('booking.for_member.title')
                    }}
                </h2>

                <template v-if="isSearching || !member">
                    <FormField
                        id="search"
                        v-slot="field"
                        :label="t('booking.for_member.find')"
                        :help="t('booking.for_member.find_help')"
                    >
                        <div class="relative">
                            <Search
                                class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-primary"
                                aria-hidden="true"
                            />
                            <Input
                                v-bind="field"
                                v-model="text"
                                autocomplete="off"
                                enterkeyhint="search"
                                maxlength="255"
                                class="pl-12"
                            />
                        </div>
                    </FormField>
                    <p
                        role="status"
                        class="text-md"
                        :class="{ 'sr-only': found.length > 0 || !search }"
                    >
                        {{
                            search && found.length === 0
                                ? t('booking.for_member.nobody')
                                : ''
                        }}
                    </p>
                    <ul
                        v-if="found.length > 0"
                        class="max-h-72 divide-y overflow-y-auto rounded-lg border"
                    >
                        <li v-for="person in found" :key="person.id">
                            <Link
                                :href="
                                    create(session.id, {
                                        query: { member: person.id },
                                    })
                                "
                                preserve-state
                                preserve-scroll
                                replace
                                class="flex items-center gap-3 px-3 py-2.5 outline-none hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring focus-visible:ring-inset"
                                @success="isSearching = false"
                            >
                                <PersonAvatar :name="person.name" />
                                <span class="min-w-0 wrap-anywhere">
                                    <span class="block font-semibold">{{
                                        person.name
                                    }}</span>
                                    <span
                                        class="block text-sm text-muted-foreground"
                                        >{{ person.email }}</span
                                    >
                                </span>
                            </Link>
                        </li>
                    </ul>
                </template>
                <template v-else>
                    <div
                        class="flex items-center gap-3 rounded-lg bg-muted py-2 pr-1 pl-3"
                    >
                        <PersonAvatar :name="member.name" />
                        <p class="min-w-0 flex-1 wrap-anywhere">
                            <span class="block font-semibold">{{
                                member.name
                            }}</span>
                            <span class="block text-sm text-muted-foreground">{{
                                terms.credits
                                    ? t('booking.for_member.credits', {
                                          count: terms.credits.left,
                                          day: dayText(
                                              terms.credits.lastValidOn,
                                          ),
                                      })
                                    : t('booking.for_member.no_credits')
                            }}</span>
                        </p>
                        <Button
                            variant="ghost"
                            size="icon"
                            :aria-label="t('booking.for_member.change')"
                            @click="changeMember"
                        >
                            <Pencil aria-hidden="true" />
                        </Button>
                    </div>

                    <p v-if="memberBooking" class="font-semibold">
                        {{
                            t('booking.for_member.has_spot', {
                                name,
                                spot: memberBooking.spot.label,
                            })
                        }}
                    </p>
                    <template v-else-if="!terms.credits">
                        <Alert variant="warning">
                            <TriangleAlert aria-hidden="true" />
                            <AlertTitle>{{
                                t('booking.for_member.no_credit')
                            }}</AlertTitle>
                            <AlertDescription class="text-foreground">{{
                                t('booking.for_member.no_credit_text', {
                                    name,
                                    location: room.location.name,
                                    day: localDay(
                                        session.startsAt,
                                        room.location.timeZone,
                                    ),
                                })
                            }}</AlertDescription>
                        </Alert>
                        <Button as-child>
                            <Link :href="sell(member.id)">{{
                                t('booking.for_member.sell')
                            }}</Link>
                        </Button>
                    </template>
                    <template v-else>
                        <dl class="grid gap-2 text-md">
                            <div class="flex justify-between gap-4">
                                <dt class="text-muted-foreground">
                                    {{ t('booking.for_member.credit_from') }}
                                </dt>
                                <dd class="text-right wrap-anywhere">
                                    {{ creditsName(terms.credits) }}
                                </dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-muted-foreground">
                                    {{ t('booking.credits_after') }}
                                </dt>
                                <dd>
                                    <span class="sr-only">{{
                                        t('booking.credits_change', {
                                            before: terms.credits.left,
                                            after: terms.credits.left - 1,
                                        })
                                    }}</span>
                                    <span
                                        class="flex items-center gap-1.5"
                                        aria-hidden="true"
                                    >
                                        {{ terms.credits.left }}
                                        <ArrowRight class="size-4" />
                                        {{ terms.credits.left - 1 }}
                                    </span>
                                </dd>
                            </div>
                        </dl>
                        <LateAlert
                            v-if="!terms.isInTime"
                            :title="t('booking.for_member.late', { name })"
                            :terms="terms"
                            :location="room.location"
                        />
                        <Form
                            v-slot="{ processing }"
                            v-bind="store.form(session.id)"
                        >
                            <input
                                type="hidden"
                                name="member_id"
                                :value="member.id"
                            />
                            <input
                                type="hidden"
                                name="spot_id"
                                :value="chosen?.id"
                            />
                            <input
                                type="hidden"
                                name="version"
                                :value="session.version"
                            />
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
                            <Button
                                type="submit"
                                class="w-full"
                                :disabled="!chosen || processing"
                            >
                                <Spinner v-if="processing" />
                                {{
                                    chosen
                                        ? t('booking.for_member.book', {
                                              spot: chosen.label,
                                              name,
                                          })
                                        : t('booking.choose_first')
                                }}
                            </Button>
                        </Form>
                        <p
                            v-if="terms.isInTime"
                            class="text-sm text-muted-foreground"
                        >
                            {{
                                t('booking.for_member.returns_until', {
                                    time: limitTime(
                                        terms.cancelUntil,
                                        room.location,
                                    ),
                                })
                            }}
                        </p>
                    </template>
                </template>
            </template>
        </template>
    </BookingColumns>
</template>
