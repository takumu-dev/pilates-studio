<script setup lang="ts">
defineProps<{
    kind: 'reformer' | 'mat';
    label: string;
    selected?: boolean;
}>();
</script>

<!-- A reformer or a mat from above, with the label of the spot. -->
<template>
    <svg viewBox="0 0 72 112" aria-hidden="true">
        <template v-if="kind === 'reformer'">
            <rect
                x="5"
                y="3"
                width="62"
                height="106"
                rx="9"
                class="fill-wood"
            />
            <rect
                x="10"
                y="8"
                width="52"
                height="96"
                rx="5"
                class="fill-wood-soft"
            />
            <rect
                x="8"
                y="13"
                width="56"
                height="5"
                rx="2.5"
                class="fill-wood-ink"
            />
            <path
                d="M24 20v13M32 20v13M40 20v13M48 20v13"
                stroke-width="2"
                stroke-dasharray="2 1.5"
                class="stroke-wood-ink"
            />
        </template>
        <g
            stroke-width="1.5"
            :class="
                selected
                    ? 'fill-primary stroke-primary'
                    : 'fill-card stroke-input'
            "
        >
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
            x="36"
            y="64"
            text-anchor="middle"
            :font-size="label.length > 3 ? 15 : 18"
            font-weight="700"
            :class="selected ? 'fill-primary-foreground' : 'fill-foreground'"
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
    </svg>
</template>
