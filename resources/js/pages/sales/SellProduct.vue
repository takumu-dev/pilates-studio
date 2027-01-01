<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Clock } from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import FormField from '@/components/FormField.vue';
import PageTitle from '@/components/PageTitle.vue';
import TextLink from '@/components/TextLink.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { dayRange } from '@/lib/localTime';
import { rupiah } from '@/lib/rupiah';
import { t } from '@/lib/texts';
import type { Member } from '@/modules/people/types';
import type { Location } from '@/modules/places/types';
import DetailRows from '@/modules/sales/DetailRows.vue';
import {
    creditKindNames,
    locationName,
    productName,
    saleTerm,
} from '@/modules/sales/names';
import type { SaleOffer } from '@/modules/sales/types';
import { index as findMember, show } from '@/routes/members';
import { create, store } from '@/routes/sales';

defineOptions({
    layout: ({ member }: { member: Member }) => ({
        back: { title: t('sales.sell'), href: show(member.id) },
    }),
});

const props = defineProps<{
    member: Member;
    /** All locations of the studio, for the names. */
    locations: Location[];
    ownLocations: Location[];
    /** The location of the sale. */
    location: { id: number; taxName: string; taxRatePercent: number };
    offers: SaleOffer[];
    saleKey: string;
}>();

const [firstName = props.member.name] = props.member.name.split(' ');
const groups = computed(() =>
    [
        {
            type: 'membership',
            kind: 'group',
            title: t('sales.products.memberships'),
        },
        {
            type: 'package',
            kind: 'group',
            title: t('sales.sale.group_packages'),
        },
        {
            type: 'package',
            kind: 'private',
            title: t('sales.sale.private_packages'),
        },
    ]
        .map((group) => ({
            ...group,
            offers: props.offers.filter(
                ({ product: { details } }) =>
                    details.type === group.type &&
                    details.creditKind === group.kind,
            ),
        }))
        .filter(({ offers }) => offers.length > 0),
);

const chosenId = ref<number>();
// The owner can stop the product while the page is open.
const chosen = computed(() =>
    props.offers.find(({ product }) => product.id === chosenId.value),
);
const rows = computed(() => {
    if (!chosen.value) {
        return [];
    }

    const { product, tax, firstValidOn, lastValidOn } = chosen.value;
    const isMembership = product.details.type === 'membership';
    const credits = {
        count: product.details.credits,
        kind: creditKindNames[product.details.creditKind](),
    };

    return [
        {
            name: t('sales.credits'),
            value: isMembership
                ? t('sales.credit_amount_month', credits)
                : t('sales.credit_amount', credits),
        },
        {
            name: isMembership ? t('sales.first_month') : t('sales.valid'),
            value: dayRange(firstValidOn, lastValidOn),
        },
        {
            name: t('sales.sale_location'),
            value: locationName(props.location.id, props.locations),
        },
        {
            name: t('sales.included_tax', {
                name: props.location.taxName,
                rate: props.location.taxRatePercent,
            }),
            value: rupiah(tax),
        },
    ];
});

/** No sale until the page shows the terms of the selected location. */
const isChangingLocation = ref(false);

/** The tax and the first valid day belong to the location, so the server calculates them again. */
function changeLocation(event: Event) {
    const select = event.target as HTMLSelectElement;
    router.get(
        create(props.member.id, { query: { location: select.value } }),
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => (isChangingLocation.value = true),
            onFinish: () => {
                isChangingLocation.value = false;
                // After an error, the page still sells at the old location.
                void nextTick(() => {
                    select.value = String(props.location.id);
                });
            },
        },
    );
}

const form = useForm({});

function sell() {
    form.transform(() => ({
        product: chosen.value?.product.id,
        location: props.location.id,
        terms: chosen.value?.terms,
        sale_key: props.saleKey,
    })).submit(store(props.member.id), { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('sales.sale.title', { name: member.name })" />

    <form
        class="grid flex-1 content-start items-start gap-5 lg:grid-cols-[minmax(0,1fr)_360px] lg:gap-7"
        @submit.prevent="sell"
    >
        <div class="grid min-w-0 gap-5 lg:gap-6">
            <header class="wrap-anywhere">
                <PageTitle>{{
                    t('sales.sale.title', { name: member.name })
                }}</PageTitle>
                <div class="flex flex-wrap items-center gap-x-3">
                    <span class="text-muted-foreground max-lg:w-full">{{
                        member.email
                    }}</span>
                    <Badge v-if="!member.isEmailConfirmed" variant="warning">
                        <Clock aria-hidden="true" />{{
                            t('people.members.not_confirmed')
                        }}
                    </Badge>
                    <TextLink :href="findMember()">{{
                        t('sales.sale.change_member')
                    }}</TextLink>
                </div>
            </header>

            <FormField
                v-if="ownLocations.length > 1"
                id="location"
                v-slot="field"
                :label="t('sales.sale_location')"
            >
                <select
                    v-bind="field"
                    :value="location.id"
                    class="h-12 w-full rounded-lg border-[1.5px] border-input bg-card px-3 outline-none focus-visible:ring-[3px] focus-visible:ring-ring"
                    @change="changeLocation"
                >
                    <option
                        v-for="{ id, name } in ownLocations"
                        :key="id"
                        :value="id"
                    >
                        {{ name }}
                    </option>
                </select>
            </FormField>

            <p v-if="offers.length === 0">{{ t('sales.sale.no_products') }}</p>
            <fieldset
                v-for="group in groups"
                :key="group.title"
                class="grid min-w-0"
            >
                <legend class="mb-3 text-lg font-bold">
                    {{ group.title }}
                </legend>
                <div class="divide-y overflow-hidden rounded-xl border bg-card">
                    <label
                        v-for="{ product } in group.offers"
                        :key="product.id"
                        class="flex cursor-pointer items-center gap-3 px-4 py-3 has-checked:bg-accent has-focus-visible:ring-[3px] has-focus-visible:ring-ring has-focus-visible:ring-inset"
                    >
                        <input
                            v-model="chosenId"
                            type="radio"
                            name="product"
                            :value="product.id"
                            class="size-5 shrink-0 accent-primary outline-none"
                        />
                        <span class="min-w-0 flex-1 wrap-anywhere">
                            <span class="block font-semibold">{{
                                product.details.name
                            }}</span>
                            <span
                                class="block text-sm text-muted-foreground in-[label:has(:checked)]:text-foreground"
                                >{{
                                    saleTerm(product.details, locations)
                                }}</span
                            >
                        </span>
                        <span class="text-right">
                            <strong>{{
                                rupiah(product.details.price)
                            }}</strong><span
                                v-if="product.details.type === 'membership'"
                                class="text-sm"
                                >{{ t('sales.each_month') }}</span
                            >
                        </span>
                    </label>
                </div>
            </fieldset>
        </div>

        <!-- On a phone, the total and the button are always at the bottom of the screen. -->
        <aside
            class="grid gap-4 border bg-card p-4 max-lg:sticky max-lg:bottom-0 max-lg:-mx-4 max-lg:-mb-6 max-lg:rounded-t-xl max-lg:border-x-0 max-lg:shadow-lg md:max-lg:-mx-6 lg:rounded-xl lg:p-5"
        >
            <template v-if="chosen">
                <div class="max-lg:hidden">
                    <h2 class="text-lg font-bold wrap-anywhere">
                        {{ productName(chosen.product.details) }}
                    </h2>
                    <DetailRows :rows="rows" />
                </div>
                <p class="flex items-baseline justify-between gap-4">
                    {{ t('sales.total') }}
                    <strong class="text-2xl">{{
                        rupiah(chosen.product.details.price)
                    }}</strong>
                </p>
            </template>
            <Button
                type="submit"
                data-test="sell"
                :disabled="!chosen || form.processing || isChangingLocation"
            >
                <Spinner v-if="form.processing || isChangingLocation" />
                {{ chosen ? t('sales.sale.confirm') : t('sales.sale.choose') }}
            </Button>
            <p v-if="chosen" class="text-sm text-muted-foreground">
                {{ t('sales.sale.note', { name: firstName }) }}
            </p>
        </aside>
    </form>
</template>
