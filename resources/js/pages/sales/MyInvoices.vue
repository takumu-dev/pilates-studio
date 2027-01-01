<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PageTitle from '@/components/PageTitle.vue';
import { t } from '@/lib/texts';
import InvoiceList from '@/modules/sales/InvoiceList.vue';
import type { Invoice } from '@/modules/sales/types';
import { index as credits } from '@/routes/credits';

defineOptions({
    layout: () => ({
        back: { title: t('credits.mine'), href: credits() },
    }),
});

defineProps<{
    invoices: Invoice[];
}>();
</script>

<template>
    <Head :title="t('sales.invoice.mine')" />

    <div class="grid w-full max-w-2xl gap-4 pb-6">
        <PageTitle>{{ t('sales.invoice.mine') }}</PageTitle>
        <p v-if="invoices.length === 0">{{ t('sales.invoice.none') }}</p>
        <InvoiceList v-else :invoices="invoices" />
    </div>
</template>
