<script setup lang="ts">
import PageTitle from '@/components/PageTitle.vue';
import { Badge } from '@/components/ui/badge';
import { localDay } from '@/lib/localTime';
import { t } from '@/lib/texts';
import { sessionTime } from '@/modules/booking/describe';
import type { Room } from '@/modules/places/types';
import type { Session } from '@/modules/schedule/types';

defineProps<{
    session: Session;
    room: Room;
    free: number;
    /** The staff also sees the name of the room. */
    hasRoom?: boolean;
}>();
</script>

<template>
    <header class="flex items-start justify-between gap-4">
        <div class="min-w-0 wrap-anywhere">
            <PageTitle>{{ session.classType }}</PageTitle>
            <p class="mt-0.5 text-md text-muted-foreground">
                {{ localDay(session.startsAt, room.location.timeZone) }}<br />
                {{ sessionTime(session, room.location) }},
                {{ room.location.name }}<br />
                <template v-if="hasRoom">{{ room.name }}<br /></template>
                {{ session.instructor }}
            </p>
        </div>
        <Badge class="mt-1">{{
            t('booking.free_count', { count: free })
        }}</Badge>
    </header>
</template>
