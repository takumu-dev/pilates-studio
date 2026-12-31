<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import PageTitle from '@/components/PageTitle.vue';
import PersonAvatar from '@/components/PersonAvatar.vue';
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
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/lib/texts';
import RoleFields from '@/modules/people/RoleFields.vue';
import type { TeamPerson } from '@/modules/people/types';
import type { Location } from '@/modules/places/types';
import { destroy, index, update } from '@/routes/team';

defineOptions({
    layout: () => ({
        back: { title: t('people.team.title'), href: index() },
    }),
});

const props = defineProps<{
    person: TeamPerson;
    locations: Location[];
    canChooseManagers: boolean;
}>();

const form = useForm({
    roles: props.person.roles,
    // A manager sees and changes only the own locations.
    locations: props.locations
        .map(({ id }) => id)
        .filter((id) => props.person.locationIds.includes(id)),
});
</script>

<template>
    <Head :title="t('people.change.title')" />

    <form
        class="grid max-w-[620px] gap-4"
        @submit.prevent="
            form.put(update.url(person.id), { preserveScroll: 'errors' })
        "
    >
        <PageTitle>{{ t('people.change.title') }}</PageTitle>
        <div class="flex items-center gap-3">
            <PersonAvatar :name="person.name" />
            <div class="min-w-0 wrap-anywhere">
                <p class="font-semibold">{{ person.name }}</p>
                <p class="text-sm text-muted-foreground">{{ person.email }}</p>
            </div>
        </div>
        <RoleFields
            v-model:roles="form.roles"
            v-model:location-ids="form.locations"
            :locations="locations"
            :can-choose-managers="canChooseManagers"
            :fixed-reason="
                person.canChangeRoles
                    ? undefined
                    : t('people.change.works_elsewhere')
            "
            :errors="form.errors"
        />
        <div class="flex flex-wrap justify-between gap-3">
            <Button type="submit" :disabled="form.processing">
                <Spinner v-if="form.processing" />
                {{ t('people.change.save') }}
            </Button>
            <Dialog>
                <DialogTrigger as-child>
                    <Button type="button" variant="ghost">{{
                        t('people.change.remove')
                    }}</Button>
                </DialogTrigger>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle class="pr-10 wrap-anywhere">{{
                            t('people.change.remove_question', {
                                name: person.name,
                            })
                        }}</DialogTitle>
                        <DialogDescription>{{
                            t('people.change.remove_text')
                        }}</DialogDescription>
                    </DialogHeader>
                    <DialogFooter class="gap-2">
                        <DialogClose as-child>
                            <Button variant="outline">{{
                                t('people.change.cancel')
                            }}</Button>
                        </DialogClose>
                        <Button variant="destructive" as-child>
                            <Link
                                :href="destroy(person.id)"
                                as="button"
                                data-test="confirm-remove"
                                >{{ t('people.change.remove') }}</Link
                            >
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    </form>
</template>
