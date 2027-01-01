<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { Printer } from '@lucide/vue';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import PageTitle from '@/components/PageTitle.vue';
import { Button } from '@/components/ui/button';
import { dayText, localDate, localTime } from '@/lib/localTime';
import { rupiah } from '@/lib/rupiah';
import { t } from '@/lib/texts';
import DetailRows from '@/modules/sales/DetailRows.vue';
import InvoiceState from '@/modules/sales/InvoiceState.vue';
import {
    paymentMethodNames,
    productContents,
    productName,
} from '@/modules/sales/names';
import type { Invoice, Payment } from '@/modules/sales/types';
import { index as invoices } from '@/routes/invoices';
import { index as sales } from '@/routes/sales';

defineOptions({
    layout: ({ isStaff }: { isStaff: boolean }) => ({
        back: isStaff
            ? { title: t('sales.title'), href: sales() }
            : { title: t('sales.invoice.mine'), href: invoices() },
    }),
});

const props = defineProps<{
    invoice: Invoice;
    /** The name of the member. */
    member: string;
    /** The location of the sale. */
    location: { name: string; address: string; timeZone: string };
    payments: Payment[];
    isStaff: boolean;
}>();

const page = usePage();
const title = computed(() =>
    t('sales.invoice.title', { number: props.invoice.number }),
);
const people = computed(() => [
    { name: t('sales.invoice.for'), value: props.member },
    {
        name: t('sales.invoice.issued'),
        value: dayText(props.invoice.issuedOn),
    },
]);

function print() {
    window.print();
}
</script>

<template>
    <Head :title="title" />

    <div class="grid w-full max-w-2xl gap-5 pb-6">
        <article
            class="grid gap-5 rounded-xl border bg-card p-4 lg:p-6 print:border-0 print:p-0"
        >
            <header class="grid gap-3">
                <div>
                    <p class="font-bold">
                        {{ page.props.name }}, {{ location.name }}
                    </p>
                    <p class="text-md text-muted-foreground">
                        {{ location.address }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <PageTitle>{{ title }}</PageTitle>
                    <InvoiceState :is-paid="invoice.paidOn !== null" />
                </div>
            </header>

            <DetailRows :rows="people" class="border-y" />

            <section class="grid gap-3">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0 wrap-anywhere">
                        <p class="font-semibold">
                            {{ productName(invoice.product) }}
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{ productContents(invoice.product) }}
                        </p>
                    </div>
                    <p>{{ rupiah(invoice.total) }}</p>
                </div>
                <dl class="grid gap-1 border-t pt-3">
                    <div class="flex items-baseline justify-between gap-4">
                        <dt>{{ t('sales.total') }}</dt>
                        <dd class="text-xl font-bold">
                            {{ rupiah(invoice.total) }}
                        </dd>
                    </div>
                    <div
                        class="flex justify-between gap-4 text-md text-muted-foreground"
                    >
                        <dt>
                            {{
                                t('sales.included_tax', {
                                    name: invoice.taxName,
                                    rate: invoice.taxRatePercent,
                                })
                            }}
                        </dt>
                        <dd>{{ rupiah(invoice.tax) }}</dd>
                    </div>
                </dl>
            </section>

            <section v-if="payments.length > 0" class="grid gap-2">
                <Heading :title="t('payments.title')" />
                <div
                    v-for="(payment, number) in payments"
                    :key="number"
                    class="flex items-start justify-between gap-4 border-t pt-3"
                >
                    <div class="min-w-0 wrap-anywhere">
                        <p class="font-semibold">
                            {{ paymentMethodNames[payment.method]() }}
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{
                                t('payments.received_on', {
                                    day: dayText(payment.receivedOn),
                                })
                            }}
                        </p>
                        <p
                            v-if="payment.recordedBy"
                            class="text-sm text-muted-foreground print:hidden"
                        >
                            {{
                                t('payments.recorded', {
                                    name: payment.recordedBy,
                                    time: `${localDate(payment.recordedAt, location.timeZone)}, ${localTime(payment.recordedAt, location.timeZone)}`,
                                })
                            }}
                        </p>
                    </div>
                    <p>{{ rupiah(payment.amount) }}</p>
                </div>
            </section>
        </article>
        <Button
            variant="outline"
            class="justify-self-start print:hidden"
            @click="print"
        >
            <Printer aria-hidden="true" />{{ t('sales.invoice.print') }}
        </Button>
    </div>
</template>
