<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import PageTitle from '@/components/PageTitle.vue';
import { Button } from '@/components/ui/button';
import { localDate, localTime } from '@/lib/localTime';
import { t } from '@/lib/texts';
import { locationNames, roleNames } from '@/modules/people/roles';
import type { Change, RolesValue } from '@/modules/people/types';
import type { Location } from '@/modules/places/types';
import { describeSalesChange } from '@/modules/sales/changes';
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

/** The person or the product that the change is about. */
function subject(change: Change): string | null {
    return change.kind === 'product' || change.kind === 'product_sale'
        ? change.newValue.name
        : change.person;
}

function describe(change: Change, time: 'oldValue' | 'newValue'): string {
    return change.kind === 'roles'
        ? describeRoles(change[time])
        : describeSalesChange(change, time, props.locations);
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
