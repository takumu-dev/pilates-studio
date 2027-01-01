<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    kind: 'reformer' | 'mat';
    label?: string;
    selected?: boolean;
    /** A different person has the spot. A selected spot is never grey. */
    taken?: boolean;
}>();

const isGrey = computed(() => props.taken && !props.selected);
const place = computed(() => {
    if (props.selected) {
        return 'fill-primary stroke-primary';
    }

    return isGrey.value
        ? 'fill-taken stroke-taken-ink/50'
        : 'fill-card stroke-input';
});
const ink = computed(() => {
    if (props.selected) {
        return 'fill-primary-foreground';
    }

    return isGrey.value ? 'fill-taken-ink' : 'fill-foreground';
});
</script>

<!-- A reformer or a mat from above, with or without the label of the spot. -->
<template>
    <svg viewBox="0 0 72 112" aria-hidden="true">
        <template v-if="kind === 'reformer'">
            <rect
                x="5"
                y="3"
                width="62"
                height="106"
                rx="9"
                :class="isGrey ? 'fill-taken-ink/25' : 'fill-wood'"
            />
            <rect
                x="10"
                y="8"
                width="52"
                height="96"
                rx="5"
                :class="isGrey ? 'fill-taken' : 'fill-wood-soft'"
            />
            <rect
                x="8"
                y="13"
                width="56"
                height="5"
                rx="2.5"
                :class="isGrey ? 'fill-taken-ink/50' : 'fill-wood-ink'"
            />
            <path
                d="M24 20v13M32 20v13M40 20v13M48 20v13"
                stroke-width="2"
                stroke-dasharray="2 1.5"
                :class="isGrey ? 'stroke-taken-ink/50' : 'stroke-wood-ink'"
            />
        </template>
        <g stroke-width="1.5" :class="place">
            <rect
                v-if="kind === 'reformer'"
                x="13"
                y="34"
                width="46"
                height="66"
                rx="9"
            />
            <template v-else>
                <rect x="10" y="8" width="52" height="96" rx="8" />
                <path
                    d="M10 20h52"
                    :class="{ 'stroke-primary-foreground': selected }"
                />
            </template>
        </g>
        <text
            v-if="label"
            x="36"
            y="64"
            text-anchor="middle"
            :font-size="label.length > 3 ? 15 : 18"
            font-weight="700"
            :class="ink"
        >
            {{ label }}
        </text>
        <path
            v-if="selected"
            d="M28 80l6 6 11-12"
            fill="none"
            stroke-width="3.5"
            stroke-linecap="round"
            stroke-linejoin="round"
            class="stroke-primary-foreground"
        />
        <path
            v-else-if="isGrey"
            d="M30 76l12 12M42 76l-12 12"
            fill="none"
            stroke-width="2.5"
            stroke-linecap="round"
            class="stroke-taken-ink"
        />
    </svg>
</template>
