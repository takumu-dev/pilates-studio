<script setup lang="ts">
import { Minus, Plus } from '@lucide/vue';
import { useId } from 'vue';

defineProps<{
    label: string;
    /** The names of the two buttons. */
    less: string;
    more: string;
    min: number;
    max: number;
}>();

const value = defineModel<number>({ required: true });
const id = useId();
const button =
    'grid size-12 place-items-center rounded-lg outline-none focus-visible:ring-[3px] focus-visible:ring-ring disabled:text-muted-foreground disabled:opacity-50';
</script>

<!-- A small whole number, with a button on each side. -->
<template>
    <div role="group" :aria-labelledby="id" class="grid gap-1.5">
        <p :id="id" class="text-sm leading-none font-semibold">{{ label }}</p>
        <div
            class="flex h-12 items-center justify-between rounded-lg border-[1.5px] border-input bg-card"
        >
            <button
                type="button"
                :class="button"
                :aria-label="less"
                :disabled="value <= min"
                @click="value--"
            >
                <Minus class="size-5" aria-hidden="true" />
            </button>
            <output class="text-lg font-bold">{{ value }}</output>
            <button
                type="button"
                :class="button"
                :aria-label="more"
                :disabled="value >= max"
                @click="value++"
            >
                <Plus class="size-5" aria-hidden="true" />
            </button>
        </div>
    </div>
</template>
