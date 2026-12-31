<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { t } from '@/lib/texts';
import { privacy } from '@/routes';

defineProps<{
    /** The version of the privacy text that the page shows. */
    privacyVersion: number;
    error?: string;
}>();

/**
 * The version that the person agrees to. The box is empty at the start, and the person must select
 * it. A newer version of the text makes it empty again.
 */
const consent = defineModel<number | null>({ required: true });

const page = usePage();
</script>

<template>
    <!-- A keyboard and a screen reader continue here after step 1. -->
    <div v-focus tabindex="-1" class="grid gap-4 outline-none">
        <p>{{ t('people.consent.data') }}</p>
        <ul class="grid gap-2.5">
            <li
                v-for="use in [
                    t('people.consent.use_bookings'),
                    t('people.consent.use_emails'),
                    t('people.consent.use_payments'),
                ]"
                :key="use"
                class="flex gap-3"
            >
                <Check
                    class="mt-0.5 size-5 shrink-0 text-primary"
                    aria-hidden="true"
                />
                {{ use }}
            </li>
        </ul>
        <p>{{ t('people.consent.rights') }}</p>
        <!-- A new tab, so that the data in the form stays. -->
        <a
            :href="privacy.url()"
            target="_blank"
            class="inline-flex min-h-11 items-center justify-self-start font-semibold text-primary underline-offset-4 hover:underline"
            >{{ t('people.consent.read') }}</a
        >
        <div class="grid gap-1.5">
            <label
                class="flex items-start gap-3 rounded-xl border-[1.5px] border-input bg-card p-4"
            >
                <Checkbox
                    :model-value="consent === privacyVersion"
                    :aria-invalid="error ? true : undefined"
                    :aria-describedby="error ? 'consent-error' : undefined"
                    @update:model-value="
                        consent = $event === true ? privacyVersion : null
                    "
                />
                {{
                    t('people.consent.agree', {
                        studio: String(page.props.name),
                    })
                }}
            </label>
            <InputError id="consent-error" :message="error" />
        </div>
    </div>
</template>
