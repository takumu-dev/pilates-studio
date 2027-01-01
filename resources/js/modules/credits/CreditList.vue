<script setup lang="ts">
import { dayText } from '@/lib/localTime';
import { t } from '@/lib/texts';
import CreditHeader from '@/modules/credits/CreditHeader.vue';
import type { MemberCredits } from '@/modules/credits/types';
import type { Location } from '@/modules/places/types';

defineProps<{
    credits: MemberCredits[];
    locations: Location[];
}>();
</script>

<template>
    <ul class="divide-y rounded-xl border bg-card">
        <li
            v-for="batch in credits"
            :key="batch.id"
            class="px-4 py-3 wrap-anywhere"
        >
            <CreditHeader :credits="batch" :locations="locations" />
            <p class="mt-1 text-md text-muted-foreground">
                <strong class="text-2xl text-primary">{{ batch.left }}</strong>
                {{
                    t('credits.left', {
                        added: batch.added,
                        day: dayText(batch.lastValidOn),
                    })
                }}
            </p>
        </li>
    </ul>
</template>
