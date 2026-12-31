<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Ban, Check, Plus } from '@lucide/vue';
import PageTitle from '@/components/PageTitle.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { rupiah } from '@/lib/rupiah';
import { t } from '@/lib/texts';
import type { Location } from '@/modules/places/types';
import { productContents, validLocations } from '@/modules/sales/names';
import type { Product } from '@/modules/sales/types';
import { create, edit } from '@/routes/products';

defineProps<{
    products: Product[];
    locations: Location[];
}>();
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
        <!-- A table on a computer, and a list of cards on a phone. -->
        <div
            v-else
            role="table"
            :aria-label="t('sales.products.packages')"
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
                    v-for="{ id, details, isOnSale } in products"
                    :key="id"
                    role="row"
                    class="grid gap-x-4 gap-y-0.5 px-4 py-3 wrap-anywhere lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1.4fr)_minmax(0,1.1fr)_8rem_8rem_6rem] lg:items-center"
                >
                    <span role="cell" class="font-semibold">{{
                        details.name
                    }}</span>
                    <span role="cell">{{ productContents(details) }}</span>
                    <span role="cell">{{
                        validLocations(details.locationIds, locations)
                    }}</span>
                    <span role="cell" class="lg:pr-2 lg:text-right">{{
                        rupiah(details.price)
                    }}</span>
                    <span role="cell" class="max-lg:pt-1">
                        <Badge v-if="isOnSale" variant="success">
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
                                :href="edit(id)"
                                :aria-label="
                                    t('sales.products.change_name', {
                                        name: details.name,
                                    })
                                "
                                >{{ t('sales.products.change') }}</Link
                            >
                        </Button>
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>
