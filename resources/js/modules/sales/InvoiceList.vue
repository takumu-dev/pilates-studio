<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from '@lucide/vue';
import { dayText } from '@/lib/localTime';
import { rupiah } from '@/lib/rupiah';
import InvoiceState from '@/modules/sales/InvoiceState.vue';
import { productName } from '@/modules/sales/names';
import type { Invoice } from '@/modules/sales/types';
import { show } from '@/routes/invoices';

defineProps<{
    invoices: Invoice[];
}>();
</script>

<!-- The invoices of one member. -->
<template>
    <ul class="divide-y overflow-hidden rounded-xl border bg-card">
        <li v-for="invoice in invoices" :key="invoice.id">
            <Link
                :href="show(invoice.id)"
                class="flex items-center gap-3 px-4 py-3 outline-none hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring focus-visible:ring-inset"
            >
                <span class="min-w-0 flex-1 wrap-anywhere">
                    <span class="block font-semibold">{{
                        productName(invoice.product)
                    }}</span>
                    <span class="block text-sm text-muted-foreground">
                        {{ invoice.number }},
                        {{ dayText(invoice.issuedOn) }}
                    </span>
                    <span class="mt-1 flex items-center gap-2">
                        {{ rupiah(invoice.total) }}
                        <InvoiceState :is-paid="invoice.paidOn !== null" />
                    </span>
                </span>
                <ChevronRight
                    class="size-5 shrink-0 text-muted-foreground"
                    aria-hidden="true"
                />
            </Link>
        </li>
    </ul>
</template>
