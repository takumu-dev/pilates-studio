<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import PageTitle from '@/components/PageTitle.vue';
import { Button } from '@/components/ui/button';
import { localDate, localTime } from '@/lib/localTime';
import { t } from '@/lib/texts';
import { locationNames, roleNames } from '@/modules/people/roles';
import type { Change, LocationValue, RolesValue } from '@/modules/people/types';
import { timeZoneNames } from '@/modules/places/names';
import type { Location } from '@/modules/places/types';
import { describeSalesChange } from '@/modules/sales/changes';
import type { ClassTypeDetails } from '@/modules/schedule/types';
import { history } from '@/routes';

const props = defineProps<{
    changes: Change[];
    /** The number of the last change, when there are older ones. */
    older: number | null;
    locations: Location[];
}>();

const timeZone = computed(() => props.locations[0]?.timeZone ?? 'UTC');

/** The name of each kind of change. */
const kinds: Record<Change['kind'], () => string> = {
    roles: () => t('people.history.roles'),
    location: () => t('people.history.location'),
    class_type: () => t('people.history.class_type'),
    booking_settings: () => t('people.history.booking_settings'),
    product: () => t('people.history.product'),
    product_sale: () => t('people.history.product_sale'),
    sale: () => t('people.history.sale'),
    payment: () => t('people.history.payment'),
};

/** For example "Manajer, Dago". */
function describeRoles({ roles, locationIds }: RolesValue): string {
    return roles.length === 0
        ? t('people.history.no_role')
        : `${roleNames(roles)}, ${locationNames(roles, locationIds, props.locations)}`;
}

/** For example "Nama pajak: PBJT, Tarif pajak: 10%". */
function describeLocation(value: LocationValue): string {
    const fields = [
        [t('places.location_name'), value.name],
        [t('places.address'), value.address],
        [
            t('places.time_zone'),
            value.timeZone && timeZoneNames[value.timeZone](),
        ],
        [t('places.tax_name'), value.taxName],
        [
            t('places.tax_rate'),
            value.taxRatePercent === undefined
                ? undefined
                : `${value.taxRatePercent}%`,
        ],
        [t('places.invoice_code'), value.invoiceCode],
    ].filter(([, text]) => text !== undefined);

    // A new location has no old values.
    return fields.length === 0
        ? '–'
        : fields.map(([name, text]) => `${name}: ${text}`).join(', ');
}

/** For example "Reformer Basic, 50 menit". */
function describeClassType({
    name,
    minutes,
}: Partial<ClassTypeDetails>): string {
    return name === undefined || minutes === undefined
        ? '–'
        : `${name}, ${t('schedule.minutes_count', { count: minutes })}`;
}

/** The person, the location, the class type or the product that the change is about. */
function subject(change: Change): string | null | undefined {
    switch (change.kind) {
        case 'location':
            return props.locations.find(
                ({ id }) => id === change.newValue.locationId,
            )?.name;
        case 'class_type':
        case 'product':
        case 'product_sale':
            return change.newValue.name;
        default:
            return change.person;
    }
}

function describe(change: Change, time: 'oldValue' | 'newValue'): string {
    switch (change.kind) {
        case 'location':
            return describeLocation(change[time]);
        case 'class_type':
            return describeClassType(change[time]);
        case 'booking_settings':
            return t('booking.settings.value', {
                hours: change[time].cancelHours,
                days: change[time].daysAhead,
            });
        case 'roles':
            return describeRoles(change[time]);
        default:
            return describeSalesChange(change, time, props.locations);
    }
}
</script>

<template>
    <Head :title="t('people.history.title')" />

    <div class="grid gap-4 lg:gap-5">
        <header>
            <PageTitle>{{ t('people.history.title') }}</PageTitle>
            <p class="text-muted-foreground">
                {{ t('people.history.description') }}
            </p>
        </header>

        <p v-if="changes.length === 0">{{ t('people.history.empty') }}</p>
        <div
            v-else
            role="table"
            :aria-label="t('people.history.title')"
            class="overflow-hidden rounded-xl border bg-card text-md"
        >
            <div role="rowgroup" class="max-lg:sr-only">
                <div
                    role="row"
                    class="grid gap-4 bg-muted px-4 py-3 text-sm font-semibold text-muted-foreground lg:grid-cols-[11rem_1fr_1.2fr_1.2fr_1.2fr]"
                >
                    <span role="columnheader">{{
                        t('people.history.time')
                    }}</span>
                    <span role="columnheader">{{
                        t('people.history.who')
                    }}</span>
                    <span role="columnheader">{{
                        t('people.history.what')
                    }}</span>
                    <span role="columnheader">{{
                        t('people.history.before')
                    }}</span>
                    <span role="columnheader">{{
                        t('people.history.after')
                    }}</span>
                </div>
            </div>
            <div role="rowgroup" class="divide-y lg:border-t">
                <div
                    v-for="change in changes"
                    :key="change.id"
                    role="row"
                    class="grid gap-x-4 gap-y-1 px-4 py-3 wrap-anywhere lg:grid-cols-[11rem_1fr_1.2fr_1.2fr_1.2fr] lg:items-center"
                >
                    <span
                        role="cell"
                        class="max-lg:text-sm max-lg:text-muted-foreground"
                    >
                        {{ localDate(change.changedAt, timeZone) }},
                        {{ localTime(change.changedAt, timeZone) }}
                    </span>
                    <span role="cell">
                        <span class="mr-1 text-muted-foreground lg:hidden">{{
                            `${t('people.history.who')}:`
                        }}</span>
                        {{
                            change.changedBy ?? t('people.history.application')
                        }}
                    </span>
                    <span role="cell" class="max-lg:order-first">
                        <span class="block font-semibold">{{
                            kinds[change.kind]()
                        }}</span>
                        <span class="block text-sm text-muted-foreground">{{
                            subject(change)
                        }}</span>
                    </span>
                    <span role="cell">
                        <span class="mr-1 text-muted-foreground lg:hidden">{{
                            `${t('people.history.before')}:`
                        }}</span>
                        {{ describe(change, 'oldValue') }}
                    </span>
                    <span role="cell">
                        <span class="mr-1 text-muted-foreground lg:hidden">{{
                            `${t('people.history.after')}:`
                        }}</span>
                        {{ describe(change, 'newValue') }}
                    </span>
                </div>
            </div>
        </div>
        <Button
            v-if="older"
            variant="outline"
            class="justify-self-start"
            as-child
        >
            <Link :href="history({ query: { before: older } })">{{
                t('people.history.older')
            }}</Link>
        </Button>
    </div>
</template>
