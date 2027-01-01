<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import FormField from '@/components/FormField.vue';
import InputError from '@/components/InputError.vue';
import PageTitle from '@/components/PageTitle.vue';
import SegmentedControl from '@/components/SegmentedControl.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { rupiah } from '@/lib/rupiah';
import { t } from '@/lib/texts';
import type { Location } from '@/modules/places/types';
import type { CreditKind, Product, ProductType } from '@/modules/sales/types';
import { index, resume, stop, store, update } from '@/routes/products';

defineOptions({
    layout: () => ({
        back: { title: t('sales.products.title'), href: index() },
    }),
});

const props = defineProps<{
    /** Null for a new product. */
    product: Product | null;
    locations: Location[];
}>();

const title = props.product
    ? t('sales.products.change_title')
    : t('sales.products.add');
const details = props.product?.details;
const form = useForm<{
    type: ProductType;
    name: string;
    credit_kind: CreditKind;
    credits: string;
    valid_days: string;
    price: number | null;
    locations: number[];
}>({
    type: details?.type ?? 'membership',
    name: details?.name ?? '',
    credit_kind: details?.creditKind ?? 'group',
    credits: String(details?.credits ?? ''),
    valid_days: String(details?.validDays ?? ''),
    price: details?.price ?? null,
    locations: details?.locationIds ?? props.locations.map(({ id }) => id),
});
const types: { value: ProductType; label: string }[] = [
    { value: 'membership', label: t('sales.products.membership') },
    { value: 'package', label: t('sales.products.package') },
];
const isMembership = computed(() => form.type === 'membership');
const kinds: { value: CreditKind; label: string }[] = [
    { value: 'group', label: t('sales.products.group') },
    { value: 'private', label: t('sales.products.private') },
];

/** The field shows "Rp2.250.000", and the form sends 2250000. */
const price = computed({
    get: () => (form.price === null ? '' : rupiah(form.price)),
    set: (text: string | number) => {
        const digits = String(text).replace(/\D/g, '').slice(0, 12);
        form.price = digits === '' ? null : Number(digits);
    },
});
const pricePerCredit = computed(() => {
    const credits = Number(form.credits);

    return form.price !== null && credits > 0
        ? rupiah(Math.round(form.price / credits))
        : undefined;
});

/** The error can be for the list or for one location in it. */
const locationsError = computed(
    () =>
        Object.entries(form.errors).find(([field]) =>
            field.startsWith('locations'),
        )?.[1],
);

function toggleLocation(id: number) {
    form.locations = form.locations.includes(id)
        ? form.locations.filter((other) => other !== id)
        : [...form.locations, id];
}

function save() {
    form.submit(props.product ? update(props.product.id) : store(), {
        preserveScroll: 'errors',
    });
}
</script>

<template>
    <Head :title="title" />

    <form
        class="grid items-start gap-5 lg:grid-cols-[minmax(0,620px)_360px] lg:gap-7"
        @submit.prevent="save"
    >
        <div class="grid min-w-0 gap-4">
            <PageTitle>{{ title }}</PageTitle>
            <!-- A membership cannot become a package later. -->
            <SegmentedControl
                v-if="!product"
                v-model="form.type"
                :label="t('sales.products.type')"
                :options="types"
                :error="form.errors.type"
            />
            <FormField
                id="name"
                v-slot="field"
                :label="t('sales.products.name')"
                :error="form.errors.name"
            >
                <Input
                    v-bind="field"
                    v-model="form.name"
                    required
                    maxlength="60"
                    autocomplete="off"
                />
            </FormField>
            <SegmentedControl
                v-if="!isMembership"
                v-model="form.credit_kind"
                :label="t('sales.products.credit_kind')"
                :options="kinds"
                :error="form.errors.credit_kind"
            />
            <div
                class="grid items-start gap-4"
                :class="isMembership ? 'sm:grid-cols-2' : 'sm:grid-cols-3'"
            >
                <FormField
                    id="credits"
                    v-slot="field"
                    :label="
                        isMembership
                            ? t('sales.products.credits_month')
                            : t('sales.products.credits')
                    "
                    :error="form.errors.credits"
                >
                    <Input
                        v-bind="field"
                        v-model="form.credits"
                        required
                        inputmode="numeric"
                        autocomplete="off"
                    />
                </FormField>
                <FormField
                    v-if="!isMembership"
                    id="valid_days"
                    v-slot="field"
                    :label="t('sales.products.valid_days')"
                    :error="form.errors.valid_days"
                >
                    <Input
                        v-bind="field"
                        v-model="form.valid_days"
                        required
                        inputmode="numeric"
                        autocomplete="off"
                    />
                </FormField>
                <FormField
                    id="price"
                    v-slot="field"
                    :label="
                        isMembership
                            ? t('sales.products.price_month')
                            : t('sales.products.price')
                    "
                    :help="t('sales.products.price_help')"
                    :error="form.errors.price"
                >
                    <Input
                        v-bind="field"
                        v-model="price"
                        required
                        inputmode="numeric"
                        autocomplete="off"
                    />
                </FormField>
            </div>
            <fieldset class="grid gap-1.5">
                <legend class="mb-1.5 text-sm font-semibold">
                    {{ t('sales.products.locations') }}
                </legend>
                <div class="rounded-xl border bg-card px-4 py-2">
                    <label
                        v-for="location in locations"
                        :key="location.id"
                        class="flex min-h-11 items-center gap-3"
                    >
                        <Checkbox
                            :model-value="form.locations.includes(location.id)"
                            @update:model-value="toggleLocation(location.id)"
                        />
                        {{ location.name }}
                    </label>
                </div>
                <InputError :message="locationsError" />
            </fieldset>
        </div>

        <aside class="grid gap-4 rounded-xl border bg-card p-4 lg:p-5">
            <div class="wrap-anywhere">
                <h2 class="text-lg font-bold">
                    {{ form.name || t('sales.product') }}
                </h2>
                <p v-if="isMembership" class="text-md text-muted-foreground">
                    {{ t('sales.products.membership') }}
                </p>
                <p v-if="price" class="mt-2">
                    <strong class="text-2xl">{{ price }}</strong>
                    <span v-if="isMembership" class="text-md">{{
                        t('sales.each_month')
                    }}</span>
                </p>
                <p v-if="pricePerCredit" class="text-md text-muted-foreground">
                    {{
                        t('sales.products.per_credit', {
                            price: pricePerCredit,
                        })
                    }}
                </p>
            </div>
            <Button type="submit" :disabled="form.processing">
                <Spinner v-if="form.processing" />
                {{
                    product
                        ? t('sales.products.save')
                        : t('sales.products.save_new')
                }}
            </Button>
            <p class="text-sm text-muted-foreground">
                {{
                    isMembership
                        ? t('sales.products.note_membership')
                        : t('sales.products.note')
                }}
            </p>

            <Button
                v-if="product && !product.isOnSale"
                variant="ghost"
                as-child
            >
                <Link :href="resume(product.id)" as="button" type="button">{{
                    t('sales.products.resume')
                }}</Link>
            </Button>
            <Dialog v-else-if="product">
                <DialogTrigger as-child>
                    <Button type="button" variant="ghost">{{
                        t('sales.products.stop')
                    }}</Button>
                </DialogTrigger>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle class="pr-10 wrap-anywhere">{{
                            t('sales.products.stop_question', {
                                name: product.details.name,
                            })
                        }}</DialogTitle>
                        <DialogDescription>
                            {{ t('sales.products.stop_nobody') }}
                            {{ t('sales.products.stop_old') }}
                            {{ t('sales.products.stop_again') }}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter class="gap-2">
                        <DialogClose as-child>
                            <Button variant="outline">{{
                                t('sales.products.cancel')
                            }}</Button>
                        </DialogClose>
                        <Button variant="destructive" as-child>
                            <Link
                                :href="stop(product.id)"
                                as="button"
                                data-test="confirm-stop"
                                >{{ t('sales.products.stop') }}</Link
                            >
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </aside>
    </form>
</template>
