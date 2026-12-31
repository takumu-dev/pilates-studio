<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import FormField from '@/components/FormField.vue';
import PageTitle from '@/components/PageTitle.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/texts';
import type { ClassType } from '@/modules/schedule/types';
import { store, update } from '@/routes/class-types';

defineProps<{
    classTypes: ClassType[];
    minMinutes: number;
    maxMinutes: number;
}>();

const USUAL_MINUTES = 50;

const isOpen = ref(false);
/** Null for a new class type. */
const changedId = ref<number | null>(null);
const changedName = ref('');
const form = useForm({ name: '', minutes: USUAL_MINUTES as number | string });

function open(type?: ClassType) {
    changedId.value = type?.id ?? null;
    changedName.value = type?.name ?? '';
    form.name = type?.name ?? '';
    form.minutes = type?.minutes ?? USUAL_MINUTES;
    form.clearErrors();
    isOpen.value = true;
}

function save() {
    form.submit(changedId.value === null ? store() : update(changedId.value), {
        preserveScroll: true,
        onSuccess: () => {
            isOpen.value = false;
        },
    });
}
</script>

<template>
    <Head :title="t('schedule.class_types.title')" />

    <div class="grid max-w-3xl gap-4 lg:gap-5">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <PageTitle>{{ t('schedule.class_types.title') }}</PageTitle>
                <p class="text-muted-foreground">
                    {{ t('schedule.class_types.help') }}
                </p>
            </div>
            <Button @click="open()">
                <Plus aria-hidden="true" />{{ t('schedule.class_types.add') }}
            </Button>
        </header>

        <p v-if="classTypes.length === 0">
            {{ t('schedule.class_types.empty') }}
        </p>
        <ul v-else class="divide-y rounded-xl border bg-card">
            <li
                v-for="type in classTypes"
                :key="type.id"
                class="flex items-center justify-between gap-3 py-2 pr-2 pl-4"
            >
                <div class="min-w-0 wrap-anywhere">
                    <p class="font-semibold">{{ type.name }}</p>
                    <p class="text-md text-muted-foreground">
                        {{
                            t('schedule.minutes_count', { count: type.minutes })
                        }}
                    </p>
                </div>
                <Button
                    variant="ghost"
                    size="sm"
                    :aria-label="
                        t('schedule.class_types.change_name', {
                            name: type.name,
                        })
                    "
                    @click="open(type)"
                    >{{ t('schedule.class_types.change') }}</Button
                >
            </li>
        </ul>
    </div>

    <Dialog v-model:open="isOpen">
        <DialogContent>
            <form class="grid gap-4" @submit.prevent="save">
                <DialogHeader>
                    <DialogTitle class="pr-10">{{
                        changedId === null
                            ? t('schedule.class_types.add')
                            : t('schedule.class_types.change_name', {
                                  name: changedName,
                              })
                    }}</DialogTitle>
                    <DialogDescription>{{
                        t('schedule.class_types.minutes_help')
                    }}</DialogDescription>
                </DialogHeader>
                <FormField
                    id="name"
                    v-slot="field"
                    :label="t('schedule.class_types.name')"
                    :error="form.errors.name"
                >
                    <Input
                        v-bind="field"
                        v-model="form.name"
                        required
                        maxlength="50"
                        autocomplete="off"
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
                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="outline">{{
                            t('schedule.do_not_change')
                        }}</Button>
                    </DialogClose>
                    <Button type="submit" :disabled="form.processing">
                        <Spinner v-if="form.processing" />
                        {{ t('schedule.class_types.save') }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
