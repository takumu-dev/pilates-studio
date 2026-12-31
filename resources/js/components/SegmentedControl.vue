<script setup lang="ts" generic="Value extends string">
import { useId } from 'vue';
import InputError from '@/components/InputError.vue';

defineProps<{
    label: string;
    options: { value: Value; label: string }[];
    help?: string;
    error?: string;
}>();

const chosen = defineModel<Value>({ required: true });
const id = useId();
</script>

<!-- One choice from a small number of short options. -->
<template>
    <fieldset class="grid min-w-0" :aria-describedby="help && `${id}-help`">
        <legend class="mb-1.5 text-sm font-semibold">{{ label }}</legend>
        <div
            class="grid auto-cols-fr grid-flow-col gap-1 rounded-full bg-muted p-1"
        >
            <label
                v-for="option in options"
                :key="option.value"
                class="relative grid h-11 cursor-pointer place-items-center rounded-full px-2 text-md font-semibold text-muted-foreground has-checked:bg-card has-checked:text-primary has-checked:shadow-sm has-focus-visible:ring-[3px] has-focus-visible:ring-ring"
            >
                <input
                    v-model="chosen"
                    type="radio"
                    :name="id"
                    :value="option.value"
                    class="absolute inset-0 cursor-pointer appearance-none rounded-full outline-none"
                />
                {{ option.label }}
            </label>
        </div>
        <p
            v-if="help"
            :id="`${id}-help`"
            class="mt-1.5 text-sm text-muted-foreground"
        >
            {{ help }}
        </p>
        <InputError :message="error" />
    </fieldset>
</template>
