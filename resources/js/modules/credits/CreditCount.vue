<script setup lang="ts">
import { countCredits } from '@/modules/credits/describe';
import type { MemberCredits } from '@/modules/credits/types';
import { creditKindNames } from '@/modules/sales/names';

defineProps<{
    credits: MemberCredits[];
}>();
</script>

<!-- For example "4 grup, 2 privat". -->
<template>
    <p class="text-sm">
        <strong class="text-base">{{ countCredits(credits, 'group') }}</strong>
        {{ creditKindNames.group() }},
        <strong class="text-base">{{
            countCredits(credits, 'private')
        }}</strong>
        {{ creditKindNames.private() }}
    </p>
</template>
