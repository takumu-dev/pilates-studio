<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarPlus, Plus, Printer } from '@lucide/vue';
import { computed } from 'vue';
import DoneHeader from '@/components/DoneHeader.vue';
import { Button } from '@/components/ui/button';
import { firstName } from '@/lib/firstName';
import { dayRange } from '@/lib/localTime';
import { rupiah } from '@/lib/rupiah';
import { t } from '@/lib/texts';
import type { Member } from '@/modules/people/types';
import type { Location } from '@/modules/places/types';
import DetailRows from '@/modules/sales/DetailRows.vue';
import {
    locationName,
    productName,
    validLocations,
} from '@/modules/sales/names';
import type { Invoice } from '@/modules/sales/types';
import { schedule } from '@/routes';
import { show } from '@/routes/invoices';
import { index as findMember } from '@/routes/members';

const props = defineProps<{
    invoice: Invoice;
    member: Member;
    locations: Location[];
}>();

const name = computed(() => firstName(props.member.name));
const title = computed(() =>
    t('sales.done.title', {
        count: props.invoice.product.credits,
        name: name.value,
    }),
);
const rows = computed(() => {
    const { product, paidOn, lastValidOn } = props.invoice;

    return [
        { name: t('sales.product'), value: productName(product) },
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
</script>

<template>
    <Head :title="title" />

    <div class="mx-auto grid w-full max-w-xl gap-5 pt-2">
        <DoneHeader :title="title">
            {{
                t('sales.done.received', {
                    total: rupiah(invoice.total),
                    location: locationName(invoice.locationId, locations),
                })
            }}<br />
            {{ t('sales.done.sent', { number: invoice.number }) }}
        </DoneHeader>
        <DetailRows :rows="rows" class="rounded-xl border bg-card px-4 py-1" />
        <div class="grid gap-3 sm:grid-cols-2">
            <Button as-child>
                <Link
                    :href="
                        schedule({
                            query: {
                                member: member.id,
                                location: invoice.locationId,
                            },
                        })
                    "
                >
                    <CalendarPlus aria-hidden="true" />{{
                        t('sales.done.book', { name })
                    }}
                </Link>
            </Button>
            <Button variant="outline" as-child>
                <Link :href="show(invoice.id)">
                    <Printer aria-hidden="true" />{{ t('sales.done.print') }}
                </Link>
            </Button>
            <Button variant="ghost" class="sm:col-span-2" as-child>
                <Link :href="findMember()">
                    <Plus aria-hidden="true" />{{ t('sales.done.next') }}
                </Link>
            </Button>
        </div>
    </div>
</template>
