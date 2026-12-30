<script setup lang="ts">
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';

const props = defineProps<{
    id: string;
    label: string;
    help?: string;
    error?: string;
}>();

const field = computed(() => {
    let describedBy: string | undefined;

    if (props.error) {
        describedBy = `${props.id}-error`;
    } else if (props.help) {
        describedBy = `${props.id}-help`;
    }

    return {
        id: props.id,
        'aria-invalid': props.error ? true : undefined,
        'aria-describedby': describedBy,
    };
});
</script>

<!-- A label, a field, its help and its error: <FormField v-slot="field" …><Input v-bind="field" /></FormField> -->
<template>
    <div class="grid gap-1.5">
        <Label :for="id">{{ label }}</Label>
        <slot v-bind="field" />
        <p v-if="help" :id="`${id}-help`" class="text-sm text-muted-foreground">
            {{ help }}
        </p>
        <InputError :id="`${id}-error`" :message="error" />
    </div>
</template>
