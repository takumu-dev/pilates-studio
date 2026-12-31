<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    /** A text that contains `strong`. */
    text: string;
    strong: string;
}>();

const parts = computed(() => {
    const start = props.text.indexOf(props.strong);

    return start < 0
        ? [props.text, '', '']
        : [
              props.text.slice(0, start),
              props.strong,
              props.text.slice(start + props.strong.length),
          ];
});
</script>

<!-- A text with one important part: the page does not know where this part is in each language. -->
<template>
    <span
        >{{ parts[0] }}<strong class="font-semibold">{{ parts[1] }}</strong
        >{{ parts[2] }}</span
    >
</template>
