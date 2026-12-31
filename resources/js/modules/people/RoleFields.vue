<script setup lang="ts">
import { computed, useId } from 'vue';
import InputError from '@/components/InputError.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { t } from '@/lib/texts';
import type { TeamRole } from '@/modules/people/types';
import type { Location } from '@/modules/places/types';

const props = defineProps<{
    locations: Location[];
    canChooseManagers: boolean;
    /** Why the roles cannot change. */
    fixedReason?: string;
    errors: Record<string, string>;
}>();

const roles = defineModel<TeamRole[]>('roles', { required: true });
const locationIds = defineModel<number[]>('locationIds', { required: true });

const id = useId();
const choices = computed(() => {
    const manager = {
        role: 'manager' as const,
        name: t('people.roles.manager'),
        help: props.canChooseManagers
            ? t('people.role_help.manager')
            : t('people.add.only_owner'),
        disabled: !props.canChooseManagers,
    };
    const all: {
        role: TeamRole;
        name: string;
        help: string;
        disabled?: boolean;
    }[] = [
        {
            role: 'instructor',
            name: t('people.roles.instructor'),
            help: t('people.role_help.instructor'),
        },
        {
            role: 'front_desk',
            name: t('people.roles.front_desk'),
            help: t('people.role_help.front_desk'),
        },
        manager,
    ];

    if (props.canChooseManagers) {
        all.push({
            role: 'owner',
            name: t('people.roles.owner'),
            help: t('people.role_help.owner'),
        });
    }

    return all;
});

function toggle<T>(values: T[], value: T): T[] {
    return values.includes(value)
        ? values.filter((other) => other !== value)
        : [...values, value];
}

/** The error can be for the list or for one item in it, for example "roles.0". */
function errorOf(field: string): string | undefined {
    return Object.entries(props.errors).find(
        ([key]) => key === field || key.startsWith(`${field}.`),
    )?.[1];
}
</script>

<template>
    <fieldset class="grid gap-1.5">
        <legend class="mb-1.5 text-sm font-semibold">
            {{ t('people.team.roles') }}
        </legend>
        <div class="rounded-xl border bg-card px-4 py-2">
            <label
                v-for="{ role, name, help, disabled } in choices"
                :key="role"
                class="flex min-h-11 items-center gap-3 py-1.5"
            >
                <Checkbox
                    :model-value="roles.includes(role)"
                    :disabled="disabled || fixedReason !== undefined"
                    :aria-describedby="`${id}-${role}`"
                    @update:model-value="roles = toggle(roles, role)"
                />
                <span>
                    <span class="block">{{ name }}</span>
                    <span
                        :id="`${id}-${role}`"
                        class="block text-sm text-muted-foreground"
                        >{{ help }}</span
                    >
                </span>
            </label>
        </div>
        <p v-if="fixedReason" class="text-sm text-muted-foreground">
            {{ fixedReason }}
        </p>
        <InputError :message="errorOf('roles')" />
    </fieldset>

    <!-- An owner has all locations. -->
    <fieldset v-if="!roles.includes('owner')" class="grid gap-1.5">
        <legend class="mb-1.5 text-sm font-semibold">
            {{ t('people.team.locations') }}
        </legend>
        <div class="rounded-xl border bg-card px-4 py-2">
            <label
                v-for="location in locations"
                :key="location.id"
                class="flex min-h-11 items-center gap-3"
            >
                <Checkbox
                    :model-value="locationIds.includes(location.id)"
                    @update:model-value="
                        locationIds = toggle(locationIds, location.id)
                    "
                />
                {{ location.name }}
            </label>
        </div>
        <InputError :message="errorOf('locations')" />
    </fieldset>
</template>
