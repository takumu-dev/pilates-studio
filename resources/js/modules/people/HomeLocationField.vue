<script setup lang="ts">
import FormField from '@/components/FormField.vue';
import SelectInput from '@/components/SelectInput.vue';
import { t } from '@/lib/texts';
import type { Location } from '@/modules/places/types';

defineProps<{
    locations: Location[];
    help?: string;
    error?: string;
}>();

const locationId = defineModel<number | null>({ required: true });
</script>

<template>
    <!-- A new studio has no location yet. -->
    <FormField
        v-if="locations.length > 0"
        id="home_location_id"
        v-slot="field"
        :label="t('people.members.home_location')"
        :help="help"
        :error="error"
    >
        <SelectInput
            v-bind="field"
            v-model="locationId"
            name="home_location_id"
            required
            :placeholder="t('people.members.choose_location')"
            :options="
                locations.map(({ id, name }) => ({ value: id, label: name }))
            "
        />
    </FormField>
</template>
