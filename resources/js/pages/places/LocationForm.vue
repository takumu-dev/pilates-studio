<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import FormField from '@/components/FormField.vue';
import PageTitle from '@/components/PageTitle.vue';
import SegmentedControl from '@/components/SegmentedControl.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/texts';
import { timeZoneNames } from '@/modules/places/names';
import type { LocationDetails, TimeZone } from '@/modules/places/types';
import { index, store, update } from '@/routes/locations';

defineOptions({
    layout: () => ({
        back: { title: t('places.title'), href: index() },
    }),
});

const props = defineProps<{
    /** Null for a new location. */
    id: number | null;
    details: LocationDetails | null;
}>();

const page = usePage();
const title =
    props.id === null ? t('places.add_location') : t('places.change_location');
const form = useForm({
    name: props.details?.name ?? '',
    address: props.details?.address ?? '',
    time_zone: props.details?.timeZone ?? 'Asia/Jakarta',
    tax_name: props.details?.taxName ?? '',
    tax_rate_percent: String(props.details?.taxRatePercent ?? ''),
    invoice_code: props.details?.invoiceCode ?? '',
    version: props.details?.version ?? null,
});
const timeZones = (
    Object.entries(timeZoneNames) as [TimeZone, () => string][]
).map(([value, name]) => ({ value, label: name() }));

const EXAMPLE_PRICE = 1_600_000;
const exampleTax = computed(() => {
    const rate = Number(form.tax_rate_percent);

    return (EXAMPLE_PRICE * rate) / (100 + rate);
});
const year = computed(() =>
    new Intl.DateTimeFormat('en', {
        year: 'numeric',
        timeZone: form.time_zone,
    }).format(new Date()),
);
const invoiceNumber = computed(
    () => `${form.invoice_code.toUpperCase() || 'KMG'}-${year.value}-0001`,
);

/** For example "Rp 1.600.000". */
function rupiah(amount: number): string {
    return new Intl.NumberFormat(page.props.locale, {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount);
}

function save() {
    form.submit(props.id === null ? store() : update(props.id), {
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
            <FormField
                id="name"
                v-slot="field"
                :label="t('places.location_name')"
                :error="form.errors.name"
            >
                <Input
                    v-bind="field"
                    v-model="form.name"
                    required
                    maxlength="50"
                    autocomplete="off"
                />
            </FormField>
            <FormField
                id="address"
                v-slot="field"
                :label="t('places.address')"
                :error="form.errors.address"
            >
                <Input
                    v-bind="field"
                    v-model="form.address"
                    required
                    maxlength="255"
                    autocomplete="off"
                />
            </FormField>
            <SegmentedControl
                v-model="form.time_zone"
                :label="t('places.time_zone')"
                :options="timeZones"
                :help="
                    t('places.time_zone_help', {
                        zone: timeZoneNames[form.time_zone](),
                    })
                "
                :error="form.errors.time_zone"
            />
            <div class="grid items-start gap-4 sm:grid-cols-2">
                <FormField
                    id="tax_name"
                    v-slot="field"
                    :label="t('places.tax_name')"
                    :error="form.errors.tax_name"
                >
                    <Input
                        v-bind="field"
                        v-model="form.tax_name"
                        required
                        maxlength="20"
                        autocomplete="off"
                    />
                </FormField>
                <FormField
                    id="tax_rate_percent"
                    v-slot="field"
                    :label="`${t('places.tax_rate')} (%)`"
                    :error="form.errors.tax_rate_percent"
                >
                    <Input
                        v-bind="field"
                        v-model="form.tax_rate_percent"
                        required
                        inputmode="numeric"
                        pattern="[0-9]{1,3}"
                        autocomplete="off"
                    />
                </FormField>
            </div>
            <FormField
                id="invoice_code"
                v-slot="field"
                :label="t('places.invoice_code')"
                :help="
                    t('places.invoice_code_help', { example: invoiceNumber })
                "
                :error="form.errors.invoice_code"
            >
                <Input
                    v-bind="field"
                    v-model="form.invoice_code"
                    required
                    minlength="2"
                    maxlength="5"
                    autocomplete="off"
                    class="uppercase"
                />
            </FormField>
        </div>
        <aside class="grid gap-4 rounded-xl border bg-card p-4 lg:p-5">
            <h2 class="text-lg font-bold">{{ t('places.invoice_example') }}</h2>
            <dl class="divide-y text-md">
                <div class="flex justify-between gap-3 py-3">
                    <dt class="text-muted-foreground">
                        {{ t('places.price') }}
                    </dt>
                    <dd class="font-medium">{{ rupiah(EXAMPLE_PRICE) }}</dd>
                </div>
                <div class="flex justify-between gap-3 py-3">
                    <dt class="min-w-0 wrap-anywhere text-muted-foreground">
                        {{
                            t('places.includes', {
                                tax: `${form.tax_name} ${form.tax_rate_percent || 0}%`,
                            })
                        }}
                    </dt>
                    <dd class="font-medium">
                        {{ rupiah(exampleTax || 0) }}
                    </dd>
                </div>
            </dl>
            <p class="text-sm text-muted-foreground">
                {{ t('places.invoice_note') }}
            </p>
            <Button type="submit" :disabled="form.processing">
                <Spinner v-if="form.processing" />
                {{ t('places.save_location') }}
            </Button>
        </aside>
    </form>
</template>
