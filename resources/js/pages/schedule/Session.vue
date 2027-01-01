<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Ban, Info } from '@lucide/vue';
import { computed, ref } from 'vue';
import FormField from '@/components/FormField.vue';
import OverlapList from '@/components/OverlapList.vue';
import PageTitle from '@/components/PageTitle.vue';
import SelectInput from '@/components/SelectInput.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import {
    addMinutes,
    dayOf,
    localClock,
    localDay,
    localTime,
    minutesBetween,
} from '@/lib/localTime';
import { t } from '@/lib/texts';
import AttendanceList from '@/modules/booking/AttendanceList.vue';
import type { Attendance } from '@/modules/booking/types';
import { useAccess } from '@/modules/people/useAccess';
import { timeZoneNames } from '@/modules/places/names';
import type { Room, TimeZone } from '@/modules/places/types';
import type { Instructor, Overlap, Session } from '@/modules/schedule/types';
import { schedule } from '@/routes';
import { create as book } from '@/routes/bookings';
import { create as bookForMember } from '@/routes/member-bookings';
import { cancel, update } from '@/routes/sessions';

type Props = {
    session: Session;
    hasStarted: boolean;
    bookings: Attendance[];
    room: Room;
    instructors: Instructor[];
};

const props = defineProps<Props>();

defineOptions({
    layout: ({ session, room: { location } }: Props) => ({
        back: {
            title: t('schedule.session'),
            href: schedule({
                query: {
                    location: location.id,
                    day: dayOf(session.startsAt, location.timeZone),
                },
            }),
        },
    }),
});

const { can } = useAccess();

const timeZone = computed(() => props.room.location.timeZone as TimeZone);
const day = computed(() => localDay(props.session.startsAt, timeZone.value));
const taken = computed(() => props.bookings.length);
const isOpen = computed(() => !props.session.isCancelled && !props.hasStarted);

/** The present instructor can stay, also after the last day at this location. */
const instructors = computed(() => {
    const { instructorId, instructor } = props.session;
    const others = props.instructors.filter(({ id }) => id !== instructorId);

    return [{ id: instructorId, name: instructor }, ...others].map(
        ({ id, name }) => ({ value: id, label: name }),
    );
});

function values() {
    return {
        instructor: props.session.instructorId,
        start: localClock(props.session.startsAt, timeZone.value),
        end: localClock(props.session.endsAt, timeZone.value),
        version: props.session.version,
    };
}

const form = useForm(values());
const isChanging = ref(false);
const overlaps = ref<Overlap[]>([]);

function openChange(open: boolean) {
    if (open) {
        Object.assign(form, values());
        form.clearErrors();
        overlaps.value = [];
    }

    isChanging.value = open;
}

/** The length stays when the user chooses a new start. */
const start = computed({
    get: () => form.start,
    set: (clock: string) => {
        if (clock !== '' && form.start !== '' && form.end !== '') {
            form.end = addMinutes(clock, minutesBetween(form.start, form.end));
        }

        form.start = clock;
    },
});

function saveChange() {
    form.submit(update(props.session.id), {
        preserveScroll: true,
        onSuccess: ({ flash }) => {
            overlaps.value = flash.overlaps ?? [];
            // After a refusal the user can correct the form. A new version has new values.
            isChanging.value = props.session.version === form.version;
        },
    });
}

const cancelForm = useForm({ version: 0 });
const isCancelling = ref(false);

function saveCancel() {
    cancelForm.version = props.session.version;
    cancelForm.submit(cancel(props.session.id), {
        preserveScroll: true,
        onFinish: () => {
            isCancelling.value = false;
        },
    });
}
</script>

<template>
    <Head :title="session.classType" />

    <div class="grid max-w-3xl gap-5">
        <header class="grid gap-3 wrap-anywhere">
            <div class="flex flex-wrap items-center gap-3">
                <PageTitle>{{ session.classType }}</PageTitle>
                <Badge v-if="session.isCancelled" variant="secondary">
                    <Ban aria-hidden="true" />{{ t('schedule.cancelled') }}
                </Badge>
            </div>
            <div class="text-muted-foreground">
                <p>
                    {{ day }}, {{ localTime(session.startsAt, timeZone) }}–{{
                        localTime(session.endsAt, timeZone)
                    }}
                    {{ timeZoneNames[timeZone]() }}
                </p>
                <p>
                    {{ room.location.name }}, {{ room.name }},
                    {{ session.instructor }}
                </p>
            </div>
        </header>

        <AttendanceList
            v-if="hasStarted && !session.isCancelled"
            :bookings="bookings"
        />
        <p v-else class="rounded-xl border bg-card p-4 font-semibold">
            {{ t('schedule.taken_of', { taken, spots: room.spots.length }) }}
        </p>

        <Alert v-if="isOpen && taken > 0">
            <Info aria-hidden="true" />
            <AlertDescription>{{
                t('schedule.has_bookings')
            }}</AlertDescription>
        </Alert>
        <div v-if="isOpen" class="flex flex-wrap gap-3">
            <template v-if="taken === 0">
                <Dialog :open="isChanging" @update:open="openChange">
                    <DialogTrigger as-child>
                        <Button variant="outline">{{
                            t('schedule.change')
                        }}</Button>
                    </DialogTrigger>
                    <DialogContent
                        class="max-h-[calc(100svh-2rem)] overflow-y-auto"
                    >
                        <form class="grid gap-4" @submit.prevent="saveChange">
                            <DialogHeader>
                                <DialogTitle class="pr-10">{{
                                    t('schedule.change')
                                }}</DialogTitle>
                                <DialogDescription>{{
                                    `${session.classType}, ${day}`
                                }}</DialogDescription>
                            </DialogHeader>
                            <OverlapList
                                v-if="overlaps.length > 0"
                                :overlaps="overlaps"
                                :title="t('schedule.overlaps.change')"
                                :help="t('schedule.overlaps.change_help')"
                                :time-zone="timeZone"
                            />
                            <FormField
                                id="instructor"
                                v-slot="field"
                                :label="t('schedule.instructor')"
                                :error="form.errors.instructor"
                            >
                                <SelectInput
                                    v-bind="field"
                                    v-model="form.instructor"
                                    :options="instructors"
                                    required
                                />
                            </FormField>
                            <div class="grid grid-cols-2 items-start gap-4">
                                <FormField
                                    id="start"
                                    v-slot="field"
                                    :label="t('schedule.new_start')"
                                    :error="form.errors.start"
                                >
                                    <Input
                                        v-bind="field"
                                        v-model="start"
                                        type="time"
                                        required
                                    />
                                </FormField>
                                <FormField
                                    id="end"
                                    v-slot="field"
                                    :label="t('schedule.new_end')"
                                    :error="form.errors.end"
                                >
                                    <Input
                                        v-bind="field"
                                        v-model="form.end"
                                        type="time"
                                        required
                                    />
                                </FormField>
                            </div>
                            <p class="text-sm text-muted-foreground">
                                {{ t('schedule.change_help') }}
                            </p>
                            <DialogFooter class="gap-2">
                                <DialogClose as-child>
                                    <Button type="button" variant="outline">{{
                                        t('schedule.do_not_change')
                                    }}</Button>
                                </DialogClose>
                                <Button
                                    type="submit"
                                    :disabled="form.processing"
                                >
                                    <Spinner v-if="form.processing" />
                                    {{ t('schedule.save_change') }}
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>
                <Dialog v-model:open="isCancelling">
                    <DialogTrigger as-child>
                        <Button variant="ghost" class="text-destructive">{{
                            t('schedule.cancel')
                        }}</Button>
                    </DialogTrigger>
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle class="pr-10 wrap-anywhere">{{
                                t('schedule.cancel_question', {
                                    class: session.classType,
                                })
                            }}</DialogTitle>
                            <DialogDescription>
                                {{
                                    `${day}, ${localTime(session.startsAt, timeZone)}`
                                }}<br />
                                {{ t('schedule.cancel_text') }}
                            </DialogDescription>
                        </DialogHeader>
                        <DialogFooter class="gap-2">
                            <DialogClose as-child>
                                <Button variant="outline">{{
                                    t('schedule.do_not_change')
                                }}</Button>
                            </DialogClose>
                            <Button
                                variant="destructive"
                                data-test="confirm-cancel"
                                :disabled="cancelForm.processing"
                                @click="saveCancel"
                            >
                                <Spinner v-if="cancelForm.processing" />
                                {{ t('schedule.cancel') }}
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
            </template>
            <Button v-if="can('book_for_members')" as-child>
                <Link :href="bookForMember(session.id)">{{
                    t('booking.for_member.title')
                }}</Link>
            </Button>
            <Button v-if="can('book_for_self')" variant="outline" as-child>
                <Link :href="book(session.id)">{{
                    t('schedule.book_for_self')
                }}</Link>
            </Button>
        </div>
    </div>
</template>
