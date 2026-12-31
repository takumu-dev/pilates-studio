<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import FormField from '@/components/FormField.vue';
import InputError from '@/components/InputError.vue';
import NumberStepper from '@/components/NumberStepper.vue';
import PageTitle from '@/components/PageTitle.vue';
import SegmentedControl from '@/components/SegmentedControl.vue';
import SpotPicture from '@/components/SpotPicture.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/texts';
import { spotCounts, spotKindNames } from '@/modules/places/names';
import type { Room, SpotDetails, SpotKind } from '@/modules/places/types';
import { index } from '@/routes/locations';
import { store, update } from '@/routes/rooms';

defineOptions({
    layout: () => ({
        back: { title: t('places.rooms'), href: index() },
    }),
});

const props = defineProps<{
    location: { id: number; name: string };
    /** Null for a new room. */
    room: Room | null;
    maxRows: number;
    maxColumns: number;
}>();

const form = useForm({
    name: props.room?.name ?? '',
    rows: props.room?.rows ?? 3,
    columns: props.room?.columns ?? 4,
    version: props.room?.version ?? null,
    spots: (props.room?.spots ?? []).map(
        ({ kind, label, row, column }): SpotDetails => ({
            kind,
            label,
            row,
            column,
        }),
    ),
});
/** A smaller map hides the spots outside it. They come back when the map is large again. */
const spots = computed(() =>
    form.spots.filter(
        ({ row, column }) => row <= form.rows && column <= form.columns,
    ),
);
const counts = computed(() => {
    const mats = spots.value.filter(({ kind }) => kind === 'mat').length;

    return spotCounts(spots.value.length - mats, mats);
});

const lastPosition = ref<{ row: number; column: number }>();
/** The chosen position. A smaller map can hide it. */
const position = computed(() =>
    lastPosition.value &&
    lastPosition.value.row <= form.rows &&
    lastPosition.value.column <= form.columns
        ? lastPosition.value
        : undefined,
);
const chosen = computed(
    () => position.value && spotAt(position.value.row, position.value.column),
);
/** A new spot gets the kind that the user chose last. */
const lastKind = ref<SpotKind>('reformer');
const content = computed({
    get: () => chosen.value?.kind ?? 'empty',
    set: (kind: SpotKind | 'empty') => {
        if (kind === 'empty') {
            remove();
        } else {
            put(kind);
        }
    },
});
const contents = [
    { value: 'reformer' as const, label: t('places.reformer') },
    { value: 'mat' as const, label: t('places.mat') },
    { value: 'empty' as const, label: t('places.empty_position') },
];

function spotAt(row: number, column: number): SpotDetails | undefined {
    return spots.value.find(
        (spot) => spot.row === row && spot.column === column,
    );
}

/** All positions of the room map, row by row. */
const positions = computed(() =>
    Array.from({ length: form.rows * form.columns }, (_, index) => {
        const row = Math.floor(index / form.columns) + 1;
        const column = (index % form.columns) + 1;

        return {
            row,
            column,
            spot: spotAt(row, column),
            isChosen:
                position.value?.row === row && position.value.column === column,
        };
    }),
);

/** For example "R9" when R1 to R8 are in use. */
function freeLabel(kind: SpotKind): string {
    const letter = kind === 'reformer' ? 'R' : 'M';
    const used = form.spots.map(({ label }) => label.toUpperCase());
    let number = 1;

    while (used.includes(`${letter}${number}`)) {
        number++;
    }

    return `${letter}${number}`;
}

function choose(row: number, column: number, { currentTarget }: Event) {
    lastPosition.value = { row, column };

    if (!chosen.value) {
        put(lastKind.value);
    }

    // On a phone, the panel with the fields is above the lower part of the map.
    void nextTick(() => {
        (currentTarget as HTMLElement).scrollIntoView({ block: 'nearest' });
    });
}

function put(kind: SpotKind) {
    lastKind.value = kind;

    if (chosen.value) {
        // A label that the user wrote stays.
        if (/^[RM]\d+$/i.test(chosen.value.label)) {
            chosen.value.label = freeLabel(kind);
        }

        chosen.value.kind = kind;
    } else if (position.value) {
        form.spots.push({ kind, label: freeLabel(kind), ...position.value });
    }
}

function remove() {
    form.spots = form.spots.filter((spot) => spot !== chosen.value);
}

function description(
    row: number,
    column: number,
    spot: SpotDetails | undefined,
): string {
    return spot
        ? t('places.spot_at', {
              label: spot.label,
              kind: spotKindNames[spot.kind](),
              row,
              column,
          })
        : t('places.empty_at', { row, column });
}

/** The first error of the room map, for example of "spots.3.label". */
const mapError = computed(
    () =>
        Object.entries(form.errors).find(([field]) =>
            /^(rows|columns|version|spots)/.test(field),
        )?.[1],
);

function save() {
    form.transform((data) => ({ ...data, spots: spots.value })).submit(
        props.room ? update(props.room.id) : store(props.location.id),
        { preserveScroll: 'errors' },
    );
}
</script>

<template>
    <Head :title="room?.name ?? t('places.add_room')" />

    <form
        class="grid items-start gap-5 md:grid-cols-[minmax(0,1fr)_300px] lg:grid-cols-[minmax(0,1fr)_340px] lg:gap-7"
        @submit.prevent="save"
    >
        <div class="grid min-w-0 gap-4">
            <header class="wrap-anywhere">
                <PageTitle>{{ room?.name ?? t('places.add_room') }}</PageTitle>
                <p class="text-muted-foreground">
                    {{ `${location.name} · ${counts}` }}
                </p>
            </header>
            <div
                class="grid max-w-[620px] grid-cols-2 items-start gap-4 lg:grid-cols-[2fr_1fr_1fr]"
            >
                <FormField
                    id="name"
                    v-slot="field"
                    :label="t('places.room_name')"
                    :error="form.errors.name"
                    class="max-lg:col-span-2"
                >
                    <Input
                        v-bind="field"
                        v-model="form.name"
                        required
                        maxlength="50"
                        autocomplete="off"
                    />
                </FormField>
                <NumberStepper
                    v-model="form.rows"
                    :label="t('places.rows')"
                    :less="t('places.less', { name: t('places.rows') })"
                    :more="t('places.more', { name: t('places.rows') })"
                    :min="1"
                    :max="maxRows"
                />
                <NumberStepper
                    v-model="form.columns"
                    :label="t('places.columns')"
                    :less="t('places.less', { name: t('places.columns') })"
                    :more="t('places.more', { name: t('places.columns') })"
                    :min="1"
                    :max="maxColumns"
                />
            </div>
            <section
                :aria-label="t('places.room_map')"
                class="overflow-x-auto rounded-xl bg-floor px-3 pt-2.5 pb-3 lg:p-6"
            >
                <p
                    class="pb-2 text-center text-sm font-semibold text-wood-ink lg:pb-4"
                >
                    {{ t('places.front_of_room') }}
                </p>
                <div
                    class="mx-auto grid gap-2 lg:gap-4"
                    :style="{
                        gridTemplateColumns: `repeat(${form.columns}, minmax(2.75rem, 1fr))`,
                        maxWidth: `${form.columns * 7.5}rem`,
                    }"
                >
                    <button
                        v-for="{ row, column, spot, isChosen } in positions"
                        :key="`${row}-${column}`"
                        type="button"
                        class="grid h-28 scroll-mb-96 place-items-center rounded-lg outline-none focus-visible:ring-[3px] focus-visible:ring-ring md:scroll-mb-4 lg:h-34"
                        :class="{
                            'border-2 border-dashed border-input text-primary aria-pressed:border-primary aria-pressed:bg-accent':
                                !spot,
                        }"
                        :aria-label="description(row, column, spot)"
                        :aria-pressed="isChosen"
                        @click="choose(row, column, $event)"
                    >
                        <SpotPicture
                            v-if="spot"
                            :kind="spot.kind"
                            :label="spot.label"
                            :selected="isChosen"
                            class="h-28 w-full lg:h-34"
                        />
                        <Plus v-else class="size-6" aria-hidden="true" />
                    </button>
                </div>
            </section>
        </div>

        <!-- On a phone, it stays below the map while the user scrolls. -->
        <aside
            class="sticky bottom-0 -mx-4 grid gap-4 border-t bg-card p-4 md:top-5 md:bottom-auto md:mx-0 md:rounded-xl md:border lg:p-5"
        >
            <h2 v-if="position" class="text-lg font-bold">
                {{ t('places.position', position) }}
            </h2>
            <p
                class="text-md text-muted-foreground"
                :class="{ '-mt-3 max-md:hidden': position }"
            >
                {{ t('places.choose_position') }}
            </p>
            <template v-if="position">
                <SegmentedControl
                    v-model="content"
                    :label="t('places.content')"
                    :options="contents"
                />
                <FormField
                    v-if="chosen"
                    id="label"
                    v-slot="field"
                    :label="t('places.label')"
                    :help="t('places.label_help')"
                >
                    <Input
                        v-bind="field"
                        v-model="chosen.label"
                        required
                        maxlength="4"
                        autocomplete="off"
                    />
                </FormField>
            </template>
            <InputError :message="mapError" />
            <Button type="submit" :disabled="form.processing">
                <Spinner v-if="form.processing" />
                {{ t('places.save_room') }}
            </Button>
            <Button
                v-if="chosen"
                type="button"
                variant="outline"
                class="max-md:hidden"
                @click="remove"
            >
                <Trash2 aria-hidden="true" />
                {{ t('places.remove_spot', { spot: chosen.label }) }}
            </Button>
        </aside>
    </form>
</template>
