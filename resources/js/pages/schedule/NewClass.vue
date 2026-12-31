<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import FormField from '@/components/FormField.vue';
import OverlapList from '@/components/OverlapList.vue';
import PageTitle from '@/components/PageTitle.vue';
import SelectInput from '@/components/SelectInput.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import {
    addDays,
    addMinutes,
    dayRange,
    daysBetween,
    localDay,
    localTime,
    weekday,
} from '@/lib/localTime';
import { t } from '@/lib/texts';
import { timeZoneNames } from '@/modules/places/names';
import type { ClassLocation, ClassType } from '@/modules/schedule/types';
import { schedule } from '@/routes';
import { store } from '@/routes/sessions';

type Props = {
    classTypes: ClassType[];
    /** The locations where the user can make a class. */
    locations: ClassLocation[];
    /** The user came from this location and this day. */
    locationId: number | null;
    day: string | null;
    minMinutes: number;
    maxMinutes: number;
};

const props = defineProps<Props>();

defineOptions({
    layout: ({ locationId, day }: Props) => ({
        back: {
            title: t('schedule.new_class'),
            href: schedule({
                query: {
                    location: locationId ?? undefined,
                    day: day ?? undefined,
                },
            }),
        },
    }),
});

const page = usePage();
const locationId = ref(props.locationId);
const location = computed(() =>
    props.locations.find(({ id }) => id === locationId.value),
);

function firstDay(): string {
    const today = location.value?.today ?? '';

    return props.day !== null && props.day > today ? props.day : today;
}

const form = useForm({
    class_type: null as number | null,
    instructor: null as number | null,
    room: onlyRoom(),
    day: firstDay(),
    start: '',
    minutes: '' as number | string,
    repeat_until: '',
});

function onlyRoom(): number | null {
    const rooms = location.value?.rooms ?? [];

    return rooms.length === 1 ? (rooms[0]?.id ?? null) : null;
}

watch(locationId, () => {
    form.room = onlyRoom();

    // An instructor can work at more than one location.
    if (!location.value?.instructors.some(({ id }) => id === form.instructor)) {
        form.instructor = null;
    }
});

const classType = computed(() =>
    props.classTypes.find(({ id }) => id === form.class_type),
);
watch(classType, (type) => {
    form.minutes = type?.minutes ?? '';
});

const repeats = ref(false);
/** The class repeats for three months, until the user chooses a different day. */
watch(repeats, (isOn) => {
    if (isOn && form.repeat_until === '' && form.day !== '') {
        form.repeat_until = addDays(form.day, 12 * 7);
    }
});

const count = computed(() =>
    repeats.value && form.day !== '' && form.repeat_until >= form.day
        ? Math.floor(daysBetween(form.day, form.repeat_until) / 7) + 1
        : 1,
);
const lastDay = computed(() => addDays(form.day, (count.value - 1) * 7));
const zone = computed(() =>
    location.value ? timeZoneNames[location.value.timeZone]() : '',
);
/** For example "18.30–19.20 WIB". */
const times = computed(() => {
    const minutes = Number(form.minutes);

    if (form.start === '' || !Number.isInteger(minutes) || minutes <= 0) {
        return '';
    }

    const [start, end] = [form.start, addMinutes(form.start, minutes)].map(
        (clock) => localTime(`2000-01-01T${clock}Z`, 'UTC'),
    );

    return `${start}–${end} ${zone.value}`;
});
const spots = computed(() => {
    const room = location.value?.rooms.find(({ id }) => id === form.room);

    return room && room.reformers + room.mats;
});

const overlaps = computed(() => page.flash.overlaps ?? []);
/** The number of sessions that the user tried to save. The form can be different now. */
const tried = ref(1);
const overlapTitle = computed(() =>
    tried.value === 1
        ? t('schedule.overlaps.class')
        : t('schedule.overlaps.repeat', {
              overlaps: new Set(overlaps.value.map(({ time }) => time.startsAt))
                  .size,
              count: tried.value,
          }),
);
const saveText = computed(() => {
    if (overlaps.value.length > 0) {
        return t('schedule.check_and_save');
    }

    return count.value === 1
        ? t('schedule.save_class')
        : t('schedule.save_sessions', { count: count.value });
});

function options(items: { id: number; name: string }[]) {
    return items.map(({ id, name }) => ({ value: id, label: name }));
}

function save() {
    tried.value = count.value;
    form.transform((data) => ({
        ...data,
        repeat_until: repeats.value ? data.repeat_until : null,
    })).submit(store(), { preserveScroll: 'errors' });
}
</script>

<template>
    <Head :title="t('schedule.new_class')" />

    <form
        class="grid items-start gap-5 lg:grid-cols-[minmax(0,640px)_minmax(280px,400px)] lg:gap-8"
        @submit.prevent="save"
    >
        <div class="grid min-w-0 gap-4">
            <PageTitle>{{ t('schedule.new_class') }}</PageTitle>
            <OverlapList
                v-if="overlaps.length > 0 && location"
                :overlaps="overlaps"
                :title="overlapTitle"
                :help="t('schedule.overlaps.help')"
                :time-zone="location.timeZone"
            />
            <Alert v-if="classTypes.length === 0" variant="warning">
                <AlertDescription>{{
                    t('schedule.no_class_types')
                }}</AlertDescription>
            </Alert>
            <div class="grid items-start gap-4 sm:grid-cols-2">
                <FormField
                    id="class_type"
                    v-slot="field"
                    :label="t('schedule.class_type')"
                    :error="form.errors.class_type"
                >
                    <SelectInput
                        v-bind="field"
                        v-model="form.class_type"
                        :options="options(classTypes)"
                        :placeholder="t('schedule.choose')"
                        required
                    />
                </FormField>
                <FormField
                    id="instructor"
                    v-slot="field"
                    :label="t('schedule.instructor')"
                    :error="form.errors.instructor"
                >
                    <SelectInput
                        v-bind="field"
                        v-model="form.instructor"
                        :options="options(location?.instructors ?? [])"
                        :placeholder="t('schedule.choose')"
                        required
                    />
                </FormField>
                <FormField
                    id="location"
                    v-slot="field"
                    :label="t('schedule.location')"
                >
                    <SelectInput
                        v-bind="field"
                        v-model="locationId"
                        :options="options(locations)"
                        required
                    />
                </FormField>
                <FormField
                    id="room"
                    v-slot="field"
                    :label="t('schedule.room')"
                    :error="form.errors.room"
                >
                    <SelectInput
                        v-bind="field"
                        v-model="form.room"
                        :options="options(location?.rooms ?? [])"
                        :placeholder="t('schedule.choose')"
                        required
                    />
                </FormField>
                <FormField
                    id="day"
                    v-slot="field"
                    :label="t('schedule.day')"
                    :help="form.day && localDay(form.day, 'UTC')"
                    :error="form.errors.day"
                >
                    <Input
                        v-bind="field"
                        v-model="form.day"
                        type="date"
                        :min="location?.today"
                        required
                    />
                </FormField>
                <div class="grid grid-cols-[3fr_2fr] items-start gap-4">
                    <FormField
                        id="start"
                        v-slot="field"
                        :label="t('schedule.start', { zone })"
                        :error="form.errors.start"
                    >
                        <Input
                            v-bind="field"
                            v-model="form.start"
                            type="time"
                            required
                        />
                    </FormField>
                    <FormField
                        id="minutes"
                        v-slot="field"
                        :label="t('schedule.minutes')"
                        :error="form.errors.minutes"
                    >
                        <Input
                            v-bind="field"
                            v-model="form.minutes"
                            type="number"
                            :min="minMinutes"
                            :max="maxMinutes"
                            required
                        />
                    </FormField>
                </div>
            </div>
            <div class="grid gap-4 rounded-xl border bg-card p-4">
                <label
                    class="flex cursor-pointer items-center justify-between gap-4"
                >
                    <span>
                        <span class="block font-semibold">{{
                            t('schedule.repeat')
                        }}</span>
                        <span
                            v-if="form.day"
                            id="repeat-help"
                            class="text-sm text-muted-foreground"
                            >{{
                                t('schedule.repeat_help', {
                                    weekday: weekday(form.day, 'long'),
                                })
                            }}</span
                        >
                    </span>
                    <input
                        v-model="repeats"
                        type="checkbox"
                        role="switch"
                        :aria-label="t('schedule.repeat')"
                        aria-describedby="repeat-help"
                        class="relative h-7 w-12 shrink-0 cursor-pointer appearance-none rounded-full bg-input transition-colors outline-none before:absolute before:top-0.5 before:left-0.5 before:size-6 before:rounded-full before:bg-card before:transition-transform checked:bg-primary checked:before:translate-x-5 focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    />
                </label>
                <FormField
                    v-if="repeats"
                    id="repeat_until"
                    v-slot="field"
                    :label="t('schedule.repeat_until')"
                    :help="
                        form.repeat_until && localDay(form.repeat_until, 'UTC')
                    "
                    :error="form.errors.repeat_until"
                    class="sm:w-1/2"
                >
                    <Input
                        v-bind="field"
                        v-model="form.repeat_until"
                        type="date"
                        :min="form.day"
                        :max="form.day && addDays(form.day, 366)"
                        required
                    />
                </FormField>
            </div>
        </div>

        <aside
            class="grid gap-4 rounded-xl border bg-card p-4 lg:sticky lg:top-5 lg:p-5"
        >
            <div class="grid gap-1" aria-live="polite">
                <h2 class="text-lg font-bold wrap-anywhere">
                    {{
                        count === 1
                            ? (classType?.name ?? t('schedule.new_class'))
                            : t('schedule.sessions_of', {
                                  count,
                                  class: classType?.name ?? '',
                              })
                    }}
                </h2>
                <div v-if="form.day" class="text-md text-muted-foreground">
                    <p>
                        {{
                            [weekday(form.day, 'long'), times]
                                .filter(Boolean)
                                .join(', ')
                        }}
                    </p>
                    <p>
                        {{ dayRange(form.day, lastDay) }}
                    </p>
                    <p v-if="spots !== undefined">
                        {{ t('schedule.spots_each', { count: spots }) }}
                    </p>
                </div>
            </div>
            <Button type="submit" :disabled="form.processing">
                <Spinner v-if="form.processing" />
                {{ saveText }}
            </Button>
            <p v-if="count > 1" class="text-sm text-muted-foreground">
                {{ t('schedule.all_or_nothing') }}
            </p>
        </aside>
    </form>
</template>
