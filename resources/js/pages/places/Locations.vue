<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronRight, LayoutGrid, Plus } from '@lucide/vue';
import { computed } from 'vue';
import PageTitle from '@/components/PageTitle.vue';
import { Button } from '@/components/ui/button';
import { localDay } from '@/lib/localTime';
import { t } from '@/lib/texts';
import { useAccess } from '@/modules/people/useAccess';
import { spotCounts, timeZoneNames } from '@/modules/places/names';
import type { Place } from '@/modules/places/types';
import { create, edit } from '@/routes/locations';
import { create as createRoom, edit as editRoom } from '@/routes/rooms';

defineProps<{
    places: Place[];
}>();

const { can } = useAccess();
const canChangeLocations = computed(() => can('manage_locations'));
const title = computed(() =>
    canChangeLocations.value ? t('places.title') : t('places.rooms'),
);

function facts({ details, today }: Place): [name: string, value: string][] {
    return [
        [t('places.time_zone'), timeZoneNames[details.timeZone]()],
        [t('places.today'), localDay(today, 'UTC')],
        [t('places.tax'), `${details.taxName} ${details.taxRatePercent}%`],
        [t('places.invoice_code'), details.invoiceCode],
    ];
}
</script>

<template>
    <Head :title="title" />

    <div class="grid gap-4 lg:gap-5">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <PageTitle>{{ title }}</PageTitle>
            <Button v-if="canChangeLocations" as-child>
                <Link :href="create()">
                    <Plus aria-hidden="true" />{{ t('places.add_location') }}
                </Link>
            </Button>
        </header>

        <p v-if="places.length === 0">{{ t('places.empty') }}</p>
        <div class="grid items-start gap-4 lg:grid-cols-2 lg:gap-5">
            <section
                v-for="place in places"
                :key="place.id"
                :aria-labelledby="`location-${place.id}`"
                class="grid min-w-0 gap-4 rounded-xl border bg-card p-4 lg:p-5"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0 wrap-anywhere">
                        <h2
                            :id="`location-${place.id}`"
                            class="text-lg font-bold"
                        >
                            {{ place.details.name }}
                        </h2>
                        <p class="text-md text-muted-foreground">
                            {{ place.details.address }}
                        </p>
                    </div>
                    <Button
                        v-if="canChangeLocations"
                        variant="outline"
                        size="sm"
                        as-child
                    >
                        <Link
                            :href="edit(place.id)"
                            :aria-label="
                                t('places.change_name', {
                                    name: place.details.name,
                                })
                            "
                            >{{ t('places.change') }}</Link
                        >
                    </Button>
                </div>
                <dl class="divide-y border-y text-md">
                    <div
                        v-for="[name, value] in facts(place)"
                        :key="name"
                        class="flex justify-between gap-3 py-3"
                    >
                        <dt class="text-muted-foreground">{{ name }}</dt>
                        <dd
                            class="min-w-0 text-right font-medium wrap-anywhere"
                        >
                            {{ value }}
                        </dd>
                    </div>
                </dl>
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="font-bold">{{ t('places.rooms') }}</h3>
                        <Button
                            variant="ghost"
                            size="sm"
                            class="-mr-4"
                            as-child
                        >
                            <Link
                                :href="createRoom(place.id)"
                                :aria-label="
                                    t('places.add_room_at', {
                                        location: place.details.name,
                                    })
                                "
                            >
                                <Plus aria-hidden="true" />{{
                                    t('places.add_room')
                                }}
                            </Link>
                        </Button>
                    </div>
                    <p
                        v-if="place.rooms.length === 0"
                        class="text-md text-muted-foreground"
                    >
                        {{ t('places.no_rooms') }}
                    </p>
                    <ul v-else class="divide-y">
                        <li v-for="room in place.rooms" :key="room.id">
                            <Link
                                :href="editRoom(room.id)"
                                class="flex min-h-14 items-center gap-3 rounded-lg py-2 outline-none hover:text-primary focus-visible:ring-[3px] focus-visible:ring-ring"
                            >
                                <LayoutGrid
                                    class="size-5 shrink-0 text-primary"
                                    aria-hidden="true"
                                />
                                <span class="min-w-0 flex-1 wrap-anywhere">
                                    <span class="block font-semibold">{{
                                        room.name
                                    }}</span>
                                    <span
                                        class="block text-sm text-muted-foreground"
                                        >{{
                                            spotCounts(
                                                room.reformers,
                                                room.mats,
                                            )
                                        }}</span
                                    >
                                </span>
                                <ChevronRight
                                    class="size-5 shrink-0 text-muted-foreground"
                                    aria-hidden="true"
                                />
                            </Link>
                        </li>
                    </ul>
                </div>
            </section>
        </div>
    </div>
</template>
