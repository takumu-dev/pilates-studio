<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed } from 'vue';
import PageTitle from '@/components/PageTitle.vue';
import { Button } from '@/components/ui/button';
import { t } from '@/lib/texts';
import type { Location } from '@/modules/places/types';
import ProductTable from '@/modules/sales/ProductTable.vue';
import type { Product } from '@/modules/sales/types';
import { create } from '@/routes/products';

const props = defineProps<{
    products: Product[];
    locations: Location[];
}>();

const groups = computed(() =>
    [
        { type: 'membership', title: t('sales.products.memberships') },
        { type: 'package', title: t('sales.products.packages') },
    ]
        .map((group) => ({
            ...group,
            products: props.products.filter(
                ({ details }) => details.type === group.type,
            ),
        }))
        .filter(({ products }) => products.length > 0),
);
</script>

<template>
    <Head :title="t('sales.products.title')" />

    <div class="grid gap-4 lg:gap-5">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <PageTitle>{{ t('sales.products.title') }}</PageTitle>
                <p class="text-muted-foreground">
                    {{ t('sales.products.description') }}
                </p>
            </div>
            <Button as-child>
                <Link :href="create()">
                    <Plus aria-hidden="true" />{{ t('sales.products.add') }}
                </Link>
            </Button>
        </header>

        <p v-if="products.length === 0">{{ t('sales.products.empty') }}</p>
        <ProductTable
            v-for="group in groups"
            :key="group.type"
            :title="group.title"
            :products="group.products"
            :locations="locations"
        />
    </div>
</template>
