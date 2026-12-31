<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Check, Plus, Printer } from '@lucide/vue';
import { computed } from 'vue';
import PageTitle from '@/components/PageTitle.vue';
import { Button } from '@/components/ui/button';
import { dayRange } from '@/lib/localTime';
import { rupiah } from '@/lib/rupiah';
import { t } from '@/lib/texts';
import type { Member } from '@/modules/people/types';
import type { Location } from '@/modules/places/types';
import DetailRows from '@/modules/sales/DetailRows.vue';
import { validLocations } from '@/modules/sales/names';
import type { Invoice } from '@/modules/sales/types';
import { show } from '@/routes/invoices';
import { members } from '@/routes/sales';

const props = defineProps<{
    invoice: Invoice;
    member: Member;
    locations: Location[];
}>();

const title = computed(() => {
    const { member, invoice } = props;
    const [firstName = member.name] = member.name.split(' ');

    return t('sales.done.title', {
        count: invoice.product.credits,
        name: firstName,
    });
});
const rows = computed(() => {
    const { product, paidOn, lastValidOn } = props.invoice;

    return [
        { name: t('sales.product'), value: product.name },
        ...(paidOn && lastValidOn
            ? [
                  {
                      name: t('sales.valid'),
                      value: dayRange(paidOn, lastValidOn),
                  },
              ]
            : []),
        {
            name: t('sales.valid_at'),
            value: validLocations(product.locationIds, props.locations),
        },
    ];
});
const locationName = computed(
    () =>
        props.locations.find(({ id }) => id === props.invoice.locationId)
            ?.name ?? '',
);
</script>

<template>
    <Head :title="title" />

    <div class="mx-auto grid w-full max-w-xl gap-5 pt-2">
        <header class="grid justify-items-center gap-2 text-center">
            <span
                class="mb-2 grid size-16 place-items-center rounded-full bg-success-soft text-success"
            >
                <Check class="size-8 stroke-[2.5]" aria-hidden="true" />
            </span>
            <PageTitle>{{ title }}</PageTitle>
            <p class="text-muted-foreground">
                {{
                    t('sales.done.received', {
                        total: rupiah(invoice.total),
                        location: locationName,
                    })
                }}<br />
                {{ t('sales.done.sent', { number: invoice.number }) }}
            </p>
        </header>
        <DetailRows :rows="rows" class="rounded-xl border bg-card px-4 py-1" />
        <div class="grid gap-3 sm:grid-cols-2">
            <Button as-child>
                <Link :href="show(invoice.id)">
                    <Printer aria-hidden="true" />{{ t('sales.done.print') }}
                </Link>
            </Button>
            <Button variant="outline" as-child>
                <Link :href="members()">
                    <Plus aria-hidden="true" />{{ t('sales.done.next') }}
                </Link>
            </Button>
        </div>
    </div>
</template>
