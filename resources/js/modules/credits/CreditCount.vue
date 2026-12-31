<script setup lang="ts">
import type { MemberCredits } from '@/modules/credits/types';
import { creditKindNames } from '@/modules/sales/names';
import type { CreditKind } from '@/modules/sales/types';

const props = defineProps<{
    credits: MemberCredits[];
}>();

function count(kind: CreditKind): number {
    return props.credits
        .filter((batch) => batch.kind === kind)
        .reduce((sum, { left }) => sum + left, 0);
}
</script>

<!-- For example "4 grup, 2 privat". -->
<template>
    <p class="text-sm">
        <strong class="text-base">{{ count('group') }}</strong>
        {{ creditKindNames.group() }},
        <strong class="text-base">{{ count('private') }}</strong>
        {{ creditKindNames.private() }}
    </p>
</template>
