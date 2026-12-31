<script setup lang="ts">
import { Check } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { dayText } from '@/lib/localTime';
import { t } from '@/lib/texts';
import type { MemberCredits } from '@/modules/credits/types';
import type { Location } from '@/modules/places/types';
import { creditKindNames, validLocations } from '@/modules/sales/names';

const props = defineProps<{
    credits: MemberCredits[];
    locations: Location[];
}>();

/** For example "grup, hanya Kemang". */
function term({ kind, locationIds }: MemberCredits): string {
    const name = creditKindNames[kind]();

    return locationIds.length === props.locations.length
        ? t('credits.valid_all', { kind: name })
        : t('credits.valid_only', {
              kind: name,
              locations: validLocations(locationIds, props.locations),
          });
}
</script>

<template>
    <ul class="divide-y rounded-xl border bg-card">
        <li
            v-for="batch in credits"
            :key="batch.id"
            class="px-4 py-3 wrap-anywhere"
        >
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h3 class="font-semibold">{{ batch.name }}</h3>
                    <p
                        class="text-sm text-muted-foreground first-letter:uppercase"
                    >
                        {{ term(batch) }}
                    </p>
                </div>
                <Badge v-if="batch.left > 0" variant="success">
                    <Check aria-hidden="true" />{{ t('credits.active') }}
                </Badge>
                <Badge v-else variant="secondary">{{
                    t('credits.used_up')
                }}</Badge>
            </div>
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
