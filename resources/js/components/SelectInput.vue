<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { computed } from 'vue';

defineProps<{
    options: { value: number | string; label: string }[];
    /** The first line, until the user selects an option. */
    placeholder?: string;
}>();

defineOptions({ inheritAttrs: false });

const value = defineModel<number | string | null>({ required: true });
const selected = computed({
    get: () => value.value ?? '',
    set: (option) => {
        value.value = option;
    },
});
</script>

<!-- The list of the device itself: it is easy to use on a phone. -->
<template>
    <div class="relative">
        <select
            v-bind="$attrs"
            v-model="selected"
            class="h-12 w-full appearance-none rounded-lg border-[1.5px] border-input bg-card pr-12 pl-3.5 text-base text-ellipsis transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive aria-invalid:ring-destructive/20"
        >
            <!-- Only an empty text makes the browser stop a form without a selection. -->
            <option v-if="placeholder" value="" disabled>
                {{ placeholder }}
            </option>
            <option
                v-for="option in options"
                :key="option.value"
                :value="option.value"
            >
                {{ option.label }}
            </option>
        </select>
        <ChevronDown
            class="pointer-events-none absolute top-1/2 right-3.5 size-5 -translate-y-1/2 text-muted-foreground"
            aria-hidden="true"
        />
    </div>
</template>
