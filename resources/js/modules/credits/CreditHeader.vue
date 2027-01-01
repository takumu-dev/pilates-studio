<script setup lang="ts">
import { Check } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { t } from '@/lib/texts';
import { creditsName, creditTerm } from '@/modules/credits/describe';
import type { MemberCredits } from '@/modules/credits/types';
import type { Location } from '@/modules/places/types';

defineProps<{
    credits: MemberCredits;
    locations: Location[];
}>();
</script>

<!-- Where the credits come from, where they are valid, and if there are some left. -->
<template>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <h3 class="font-semibold">{{ creditsName(credits) }}</h3>
            <p class="text-sm text-muted-foreground first-letter:uppercase">
                {{ creditTerm(credits, locations) }}
            </p>
        </div>
        <Badge v-if="credits.left > 0" variant="success">
            <Check aria-hidden="true" />{{ t('credits.active') }}
        </Badge>
        <Badge v-else variant="secondary">{{ t('credits.used_up') }}</Badge>
    </div>
</template>
