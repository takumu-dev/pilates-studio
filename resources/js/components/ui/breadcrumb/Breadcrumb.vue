<script lang="ts" setup>
import type { HTMLAttributes } from "vue"
import { t } from '@/lib/texts'

const props = defineProps<{
  class?: HTMLAttributes["class"]
}>()
</script>

<template>
  <nav
    :aria-label="t('layout.breadcrumbs')"
    data-slot="breadcrumb"
    :class="props.class"
  >
    <slot />
  </nav>
</template>
