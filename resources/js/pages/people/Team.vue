<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Check, Clock, TriangleAlert, UserPlus } from '@lucide/vue';
import PageTitle from '@/components/PageTitle.vue';
import PersonAvatar from '@/components/PersonAvatar.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { localShortDay } from '@/lib/localTime';
import { t } from '@/lib/texts';
import { locationNames, roleNames } from '@/modules/people/roles';
import type { TeamPerson } from '@/modules/people/types';
import { useAccess } from '@/modules/people/useAccess';
import type { Location } from '@/modules/places/types';
import { create, edit, invite } from '@/routes/team';

const props = defineProps<{
    team: TeamPerson[];
    locations: Location[];
}>();

const page = usePage();
const access = useAccess();

/** The day at a location of the person. */
function invitedOn(person: TeamPerson, invitedAt: string): string {
    const location =
        props.locations.find(({ id }) => person.locationIds.includes(id)) ??
        props.locations[0];

    return localShortDay(invitedAt, location?.timeZone ?? 'Asia/Jakarta');
}
</script>

<template>
    <Head :title="t('people.team.title')" />

    <div class="grid gap-4 lg:gap-5">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <PageTitle>{{ t('people.team.title') }}</PageTitle>
                <p class="text-muted-foreground">
                    {{ access.locationNames.value }}
                </p>
            </div>
            <Button as-child>
                <Link :href="create()">
                    <UserPlus aria-hidden="true" />{{ t('people.team.add') }}
                </Link>
            </Button>
        </header>

        <!-- A table on a computer, and a list of cards on a phone. -->
        <div
            role="table"
            :aria-label="t('people.team.title')"
            class="overflow-hidden rounded-xl border bg-card text-md"
        >
            <div role="rowgroup" class="max-lg:sr-only">
                <div
                    role="row"
                    class="grid items-center gap-4 bg-muted px-4 py-3 text-sm font-semibold text-muted-foreground lg:grid-cols-[minmax(0,2fr)_minmax(0,1.3fr)_minmax(0,1.2fr)_minmax(0,1.6fr)_8rem]"
                >
                    <span role="columnheader">{{ t('people.team.name') }}</span>
                    <span role="columnheader">{{
                        t('people.team.roles')
                    }}</span>
                    <span role="columnheader">{{
                        t('people.team.locations')
                    }}</span>
                    <span role="columnheader">{{
                        t('people.team.two_factor')
                    }}</span>
                    <span role="columnheader">
                        <span class="sr-only">{{
                            t('people.team.change')
                        }}</span>
                    </span>
                </div>
            </div>
            <div role="rowgroup" class="divide-y lg:border-t">
                <div
                    v-for="person in team"
                    :key="person.id"
                    role="row"
                    class="grid gap-x-4 gap-y-1 px-4 py-3 lg:grid-cols-[minmax(0,2fr)_minmax(0,1.3fr)_minmax(0,1.2fr)_minmax(0,1.6fr)_8rem] lg:items-center"
                >
                    <div role="cell" class="flex min-w-0 items-center gap-3">
                        <PersonAvatar :name="person.name" />
                        <div class="min-w-0">
                            <p class="font-semibold wrap-anywhere">
                                {{ person.name }}
                            </p>
                            <p
                                class="text-sm wrap-anywhere text-muted-foreground"
                            >
                                {{ person.email }}
                            </p>
                        </div>
                    </div>
                    <div role="cell" class="max-lg:pl-13">
                        {{ roleNames(person.roles) }}
                    </div>
                    <div role="cell" class="max-lg:pl-13">
                        {{
                            locationNames(
                                person.roles,
                                person.locationIds,
                                locations,
                            )
                        }}
                    </div>
                    <div role="cell" class="max-lg:pl-13">
                        <Badge v-if="person.invitedAt" variant="warning">
                            <Clock aria-hidden="true" />
                            {{
                                t('people.team.invited', {
                                    day: invitedOn(person, person.invitedAt),
                                })
                            }}
                        </Badge>
                        <template v-else>
                            <span class="mr-2 text-muted-foreground lg:hidden">
                                {{ t('people.team.two_factor') }}
                            </span>
                            <Badge v-if="person.hasTwoFactor" variant="success">
                                <Check aria-hidden="true" />
                                {{ t('people.team.active') }}
                            </Badge>
                            <Badge
                                v-else-if="person.needsTwoFactor"
                                variant="warning"
                            >
                                <TriangleAlert aria-hidden="true" />
                                {{ t('people.team.not_active') }}
                            </Badge>
                            <span v-else class="text-muted-foreground">{{
                                t('people.team.optional')
                            }}</span>
                        </template>
                    </div>
                    <div
                        role="cell"
                        class="flex flex-wrap gap-2 max-lg:pt-1 max-lg:pl-13 lg:flex-col"
                    >
                        <template v-if="person.canChange">
                            <Button variant="outline" size="sm" as-child>
                                <Link
                                    :href="edit(person.id)"
                                    :aria-label="
                                        t('people.team.change_name', {
                                            name: person.name,
                                        })
                                    "
                                    >{{ t('people.team.change') }}</Link
                                >
                            </Button>
                            <Button
                                v-if="person.invitedAt"
                                variant="outline"
                                size="sm"
                                as-child
                            >
                                <Link
                                    :href="invite(person.id)"
                                    as="button"
                                    preserve-scroll
                                    :aria-label="
                                        t('people.team.invite_again_name', {
                                            name: person.name,
                                        })
                                    "
                                    >{{ t('people.team.invite_again') }}</Link
                                >
                            </Button>
                        </template>
                    </div>
                </div>
            </div>
        </div>
        <p
            v-if="!page.props.auth.roles.includes('owner')"
            class="text-sm text-muted-foreground"
        >
            {{ t('people.team.only_owner') }}
        </p>
    </div>
</template>
