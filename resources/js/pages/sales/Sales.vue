<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import PageTitle from '@/components/PageTitle.vue';
import { Button } from '@/components/ui/button';
import { dayText } from '@/lib/localTime';
import { rupiah } from '@/lib/rupiah';
import { t } from '@/lib/texts';
import type { Location } from '@/modules/places/types';
import InvoiceState from '@/modules/sales/InvoiceState.vue';
import type { Invoice } from '@/modules/sales/types';
import { show } from '@/routes/invoices';
import { index, members as chooseMember } from '@/routes/sales';

const props = defineProps<{
    invoices: Invoice[];
    /** The number of the last invoice, when there are older ones. */
    older: number | null;
    /** The name for each number of a member. */
    members: Record<number, string>;
    locations: Location[];
}>();

const locationName = (invoice: Invoice) =>
    props.locations.find(({ id }) => id === invoice.locationId)?.name;
</script>

<template>
    <Head :title="t('sales.title')" />

    <div class="grid gap-4 lg:gap-5">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <PageTitle>{{ t('sales.title') }}</PageTitle>
            <Button as-child>
                <Link :href="chooseMember()">
                    <Plus aria-hidden="true" />{{ t('sales.sell_package') }}
                </Link>
            </Button>
        </header>

        <p v-if="invoices.length === 0">{{ t('sales.invoices.empty') }}</p>
        <!-- A table on a computer, and a list of cards on a phone. -->
        <div
            v-else
            role="table"
            :aria-label="t('sales.invoices.title')"
            class="overflow-hidden rounded-xl border bg-card text-md"
        >
            <div role="rowgroup" class="max-lg:sr-only">
                <div
                    role="row"
                    class="grid gap-4 bg-muted px-4 py-3 text-sm font-semibold text-muted-foreground lg:grid-cols-[10rem_minmax(0,1.4fr)_minmax(0,1.4fr)_8rem_8rem_9rem]"
                >
                    <span role="columnheader">{{
                        t('sales.invoices.number')
                    }}</span>
                    <span role="columnheader">{{
                        t('sales.invoices.member')
                    }}</span>
                    <span role="columnheader">{{ t('sales.product') }}</span>
                    <span role="columnheader">{{
                        t('sales.invoices.day')
                    }}</span>
                    <span role="columnheader" class="lg:pr-2 lg:text-right">{{
                        t('sales.total')
                    }}</span>
                    <span role="columnheader">{{
                        t('sales.invoices.state')
                    }}</span>
                </div>
            </div>
            <div role="rowgroup" class="divide-y lg:border-t">
                <div
                    v-for="invoice in invoices"
                    :key="invoice.id"
                    role="row"
                    class="grid gap-x-4 gap-y-0.5 px-4 py-3 wrap-anywhere lg:grid-cols-[10rem_minmax(0,1.4fr)_minmax(0,1.4fr)_8rem_8rem_9rem] lg:items-center"
                >
                    <span role="cell">
                        <Link
                            :href="show(invoice.id)"
                            :aria-label="
                                t('sales.invoices.open', {
                                    number: invoice.number,
                                })
                            "
                            class="inline-flex min-h-11 items-center font-semibold text-primary underline-offset-4 hover:underline"
                            >{{ invoice.number }}</Link
                        >
                    </span>
                    <span role="cell" class="font-semibold">{{
                        members[invoice.memberId]
                    }}</span>
                    <span role="cell">
                        {{ invoice.product.name }}
                        <span class="block text-sm text-muted-foreground">{{
                            locationName(invoice)
                        }}</span>
                    </span>
                    <span role="cell">{{ dayText(invoice.issuedOn) }}</span>
                    <span role="cell" class="lg:pr-2 lg:text-right">{{
                        rupiah(invoice.total)
                    }}</span>
                    <span role="cell" class="max-lg:pt-1">
                        <InvoiceState :is-paid="invoice.paidOn !== null" />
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
            <Link :href="index({ query: { before: older } })">{{
                t('sales.invoices.older')
            }}</Link>
        </Button>
    </div>
</template>
