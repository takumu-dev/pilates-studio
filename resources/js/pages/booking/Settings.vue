<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PageTitle from '@/components/PageTitle.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/texts';
import type { BookingSettings } from '@/modules/booking/types';
import { update } from '@/routes/booking-settings';

const props = defineProps<{
    settings: BookingSettings;
    maxCancelHours: number;
    maxDaysAhead: number;
}>();

const form = useForm({
    cancel_hours: props.settings.cancelHours,
    days_ahead: props.settings.daysAhead,
    version: props.settings.version,
});

function save() {
    form.submit(update(), {
        preserveScroll: true,
        // Also after a refusal: the form then shows the values that a different person saved.
        onSuccess: () => {
            const { cancelHours, daysAhead, version } = props.settings;
            form.cancel_hours = cancelHours;
            form.days_ahead = daysAhead;
            form.version = version;
        },
    });
}

const fields = [
    {
        id: 'cancel_hours',
        name: () => t('booking.settings.cancel_hours'),
        help: () => t('booking.settings.cancel_hours_help'),
        unit: () => t('booking.settings.hours_before'),
        min: 0,
        max: props.maxCancelHours,
    },
    {
        id: 'days_ahead',
        name: () => t('booking.settings.days_ahead'),
        help: () => t('booking.settings.days_ahead_help'),
        unit: () => t('booking.settings.days'),
        min: 1,
        max: props.maxDaysAhead,
    },
] as const;
</script>

<template>
    <Head :title="t('booking.settings.title')" />

    <form class="grid max-w-3xl gap-5" @submit.prevent="save">
        <header>
            <PageTitle>{{ t('booking.settings.title') }}</PageTitle>
            <p class="text-muted-foreground">
                {{ t('booking.settings.help') }}
            </p>
        </header>

        <section class="grid gap-3">
            <h2 class="text-lg font-bold">{{ t('booking.title') }}</h2>
            <div class="divide-y rounded-xl border bg-card px-4">
                <div
                    v-for="{ id, name, help, unit, min, max } in fields"
                    :key="id"
                    class="grid items-center gap-x-6 gap-y-2 py-4 sm:grid-cols-[minmax(0,1fr)_16rem]"
                >
                    <div>
                        <Label :for="id">{{ name() }}</Label>
                        <p
                            :id="`${id}-help`"
                            class="mt-1 text-sm text-muted-foreground"
                        >
                            {{ help() }}
                        </p>
                    </div>
                    <div>
                        <div class="flex items-center gap-2.5">
                            <Input
                                :id="id"
                                v-model="form[id]"
                                type="number"
                                inputmode="numeric"
                                :min="min"
                                :max="max"
                                required
                                class="w-24"
                                :aria-describedby="`${id}-unit ${id}-help ${id}-error`"
                                :aria-invalid="
                                    form.errors[id] ? true : undefined
                                "
                            />
                            <span :id="`${id}-unit`" class="text-md">{{
                                unit()
                            }}</span>
                        </div>
                        <InputError
                            :id="`${id}-error`"
                            :message="form.errors[id]"
                        />
                    </div>
                </div>
            </div>
        </section>

        <Button
            type="submit"
            class="sm:justify-self-start"
            :disabled="form.processing"
        >
            <Spinner v-if="form.processing" />
            {{ t('booking.settings.save') }}
        </Button>
    </form>
</template>
