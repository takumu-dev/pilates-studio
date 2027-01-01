<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Ban, Check } from '@lucide/vue';
import { useId } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { rupiah } from '@/lib/rupiah';
import { t } from '@/lib/texts';
import type { Location } from '@/modules/places/types';
import { productContents, validLocations } from '@/modules/sales/names';
import type { Product } from '@/modules/sales/types';
import { edit } from '@/routes/products';

defineProps<{
    title: string;
    products: Product[];
    locations: Location[];
}>();

const id = useId();
</script>

<!-- A table on a computer, and a list of cards on a phone. -->
<template>
    <section class="grid gap-3">
        <h2 :id="id" class="text-lg font-bold">{{ title }}</h2>
        <div
            role="table"
            :aria-labelledby="id"
            class="overflow-hidden rounded-xl border bg-card text-md"
        >
            <div role="rowgroup" class="max-lg:sr-only">
                <div
                    role="row"
                    class="grid gap-4 bg-muted px-4 py-3 text-sm font-semibold text-muted-foreground lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1.4fr)_minmax(0,1.1fr)_8rem_8rem_6rem]"
                >
                    <span role="columnheader">{{
                        t('sales.products.name')
                    }}</span>
                    <span role="columnheader">{{
                        t('sales.products.contents')
                    }}</span>
                    <span role="columnheader">{{
                        t('sales.products.locations')
                    }}</span>
                    <span role="columnheader" class="lg:pr-2 lg:text-right">{{
                        t('sales.products.price')
                    }}</span>
                    <span role="columnheader">{{
                        t('sales.products.state')
                    }}</span>
                    <span role="columnheader">
                        <span class="sr-only">{{
                            t('sales.products.change')
                        }}</span>
                    </span>
                </div>
            </div>
            <div role="rowgroup" class="divide-y lg:border-t">
                <div
                    v-for="product in products"
                    :key="product.id"
                    role="row"
                    class="grid gap-x-4 gap-y-0.5 px-4 py-3 wrap-anywhere lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1.4fr)_minmax(0,1.1fr)_8rem_8rem_6rem] lg:items-center"
                >
                    <span role="cell" class="font-semibold">{{
                        product.details.name
                    }}</span>
                    <span role="cell">{{
                        productContents(product.details)
                    }}</span>
                    <span role="cell">{{
                        validLocations(product.details.locationIds, locations)
                    }}</span>
                    <span role="cell" class="lg:pr-2 lg:text-right">{{
                        rupiah(product.details.price)
                    }}</span>
                    <span role="cell" class="max-lg:pt-1">
                        <Badge v-if="product.isOnSale" variant="success">
                            <Check aria-hidden="true" />{{
                                t('sales.products.on_sale')
                            }}
                        </Badge>
                        <Badge v-else variant="secondary">
                            <Ban aria-hidden="true" />{{
                                t('sales.products.not_on_sale')
                            }}
                        </Badge>
                    </span>
                    <span role="cell" class="max-lg:pt-2">
                        <Button variant="outline" size="sm" as-child>
                            <Link
                                :href="edit(product.id)"
                                :aria-label="
                                    t('sales.products.change_name', {
                                        name: product.details.name,
                                    })
                                "
                                >{{ t('sales.products.change') }}</Link
                            >
                        </Button>
                    </span>
                </div>
            </div>
        </div>
    </section>
</template>
