<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    CalendarPlus,
    Mail,
    Ticket,
    TicketPlus,
    TriangleAlert,
} from '@lucide/vue';
import { computed } from 'vue';
import PageTitle from '@/components/PageTitle.vue';
import PersonAvatar from '@/components/PersonAvatar.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { firstName } from '@/lib/firstName';
import { languages } from '@/lib/languages';
import { localDate } from '@/lib/localTime';
import { t } from '@/lib/texts';
import NextBookings from '@/modules/booking/NextBookings.vue';
import type { Booking } from '@/modules/booking/types';
import CreditList from '@/modules/credits/CreditList.vue';
import type { MemberCredits } from '@/modules/credits/types';
import type { Member, MemberAccount } from '@/modules/people/types';
import { useAccess } from '@/modules/people/useAccess';
import type { Location } from '@/modules/places/types';
import DetailRows from '@/modules/sales/DetailRows.vue';
import InvoiceList from '@/modules/sales/InvoiceList.vue';
import type { Invoice } from '@/modules/sales/types';
import { schedule } from '@/routes';
import { index, invite } from '@/routes/members';
import { create as sell } from '@/routes/sales';

defineOptions({
    layout: () => ({
        back: { title: t('people.members.title'), href: index() },
    }),
});

const props = defineProps<{
    member: Member;
    account: MemberAccount;
    credits: MemberCredits[];
    /** Only the next ones. */
    bookings: Booking[];
    /** Only the invoices of the own locations. */
    invoices: Invoice[];
    locations: Location[];
}>();

const { ownLocationIds } = useAccess();
const home = computed(() =>
    props.locations.find(({ id }) => id === props.member.homeLocationId),
);
const name = computed(() => firstName(props.member.name));

function day(time: string | null): string {
    const location = home.value ?? props.locations[0];

    return time === null
        ? t('people.members.no_consent')
        : localDate(time, location?.timeZone ?? 'UTC');
}

const data = computed(() => [
    {
        name: t('people.members.email_language'),
        value:
            languages.find(({ value }) => value === props.account.language)
                ?.name ?? '',
    },
    {
        name: t('auth.email'),
        value: props.member.isEmailConfirmed
            ? t('people.members.confirmed')
            : t('people.members.not_confirmed'),
    },
    { name: t('people.members.consent'), value: day(props.account.consentAt) },
    { name: t('people.members.since'), value: day(props.account.memberSince) },
]);
</script>

<template>
    <Head :title="member.name" />

    <div class="grid gap-5 pb-6">
        <header
            class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3"
        >
            <div class="flex min-w-0 items-center gap-4">
                <PersonAvatar
                    :name="member.name"
                    class="size-14 [&_[data-slot=avatar-fallback]]:text-lg"
                />
                <div class="min-w-0 wrap-anywhere">
                    <PageTitle>{{ member.name }}</PageTitle>
                    <p class="text-muted-foreground">
                        {{ member.email }}<br />
                        {{
                            [member.phone, home?.name]
                                .filter(Boolean)
                                .join(' · ')
                        }}
                    </p>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3 max-md:w-full">
                <Button as-child>
                    <Link :href="sell(member.id)">
                        <TicketPlus aria-hidden="true" />{{ t('sales.sell') }}
                    </Link>
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="schedule({ query: { member: member.id } })">
                        <CalendarPlus aria-hidden="true" />{{
                            t('booking.for_member.start')
                        }}
                    </Link>
                </Button>
            </div>
        </header>

        <div v-if="!member.isEmailConfirmed" class="grid max-w-[760px] gap-3">
            <Alert variant="warning">
                <TriangleAlert aria-hidden="true" />
                <AlertTitle>{{ t('people.members.not_confirmed') }}</AlertTitle>
                <AlertDescription class="wrap-anywhere">{{
                    account.isInvited
                        ? t('people.members.invited_text', { name })
                        : t('people.members.not_confirmed_text', {
                              name,
                          })
                }}</AlertDescription>
            </Alert>
            <Button
                variant="outline"
                size="sm"
                class="justify-self-start"
                as-child
            >
                <Link :href="invite(member.id)" as="button" preserve-scroll>
                    <Mail aria-hidden="true" />
                    {{
                        account.isInvited
                            ? t('people.members.invite_again')
                            : t('people.members.check_again')
                    }}
                </Link>
            </Button>
        </div>

        <div
            class="grid items-start gap-6 lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]"
        >
            <div class="grid gap-6">
                <section class="grid gap-3">
                    <h2 class="text-lg font-bold">{{ t('credits.title') }}</h2>
                    <CreditList
                        v-if="credits.length > 0"
                        :credits="credits"
                        :locations="locations"
                    />
                    <div
                        v-else
                        class="grid justify-items-center gap-1 rounded-xl border bg-card px-4 py-8 text-center"
                    >
                        <Ticket
                            class="size-6 text-primary"
                            aria-hidden="true"
                        />
                        <h3 class="font-semibold">{{ t('credits.none') }}</h3>
                        <p class="text-md wrap-anywhere text-muted-foreground">
                            {{ t('credits.none_help', { name }) }}
                        </p>
                    </div>
                </section>
                <NextBookings :bookings="bookings" :member-name="name" />
            </div>
            <div class="grid gap-6">
                <section class="grid gap-3">
                    <h2 class="text-lg font-bold">
                        {{ t('sales.invoice.list') }}
                    </h2>
                    <InvoiceList
                        v-if="invoices.length > 0"
                        :invoices="invoices"
                    />
                    <p v-else>{{ t('sales.invoice.member_none') }}</p>
                    <p
                        v-if="ownLocationIds.length > 0"
                        class="text-sm text-muted-foreground"
                    >
                        {{ t('sales.invoice.own_locations') }}
                    </p>
                </section>
                <section class="grid gap-3">
                    <h2 class="text-lg font-bold">
                        {{ t('people.members.data') }}
                    </h2>
                    <DetailRows
                        :rows="data"
                        class="rounded-xl border bg-card px-4 py-1"
                    />
                </section>
            </div>
        </div>
    </div>
</template>
