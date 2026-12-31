<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';

defineProps<{
    label: string;
    options: { id: number; name: string }[];
    /** The option for no filter. Without it, the user always has one of the options. */
    all?: string;
    /** The text of the option for no filter already says what it is. */
    hideLabel?: boolean;
}>();

const chosen = defineModel<number | null>({ required: true });
</script>

<!-- A filter above a list. It uses the list of the device itself, which is easy to use on a phone. -->
<template>
    <label
        class="relative inline-flex h-12 min-w-0 items-center rounded-full border-[1.5px] text-md font-semibold has-focus-visible:ring-[3px] has-focus-visible:ring-ring/50"
        :class="
            all && chosen !== null
                ? 'border-primary bg-accent text-primary'
                : 'border-input bg-card'
        "
    >
        <span
            :class="
                hideLabel
                    ? 'sr-only'
                    : 'pl-4 font-normal whitespace-nowrap text-muted-foreground'
            "
            >{{ label }}{{ hideLabel ? '' : ':' }}</span
        >
        <select
            v-model="chosen"
            class="h-full min-w-0 flex-1 cursor-pointer appearance-none rounded-full bg-transparent pr-10 text-ellipsis outline-none"
            :class="hideLabel ? 'pl-4' : 'pl-1.5'"
        >
            <option v-if="all" :value="null">{{ all }}</option>
            <option v-for="{ id, name } in options" :key="id" :value="id">
                {{ name }}
            </option>
        </select>
        <ChevronDown
            class="pointer-events-none absolute right-3.5 size-4.5"
            aria-hidden="true"
        />
    </label>
</template>
