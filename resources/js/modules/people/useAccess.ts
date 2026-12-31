import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { locationNames, roleNames } from '@/modules/people/roles';
import type { Permission } from '@/modules/people/types';

/** What the user who is signed in can see. The server also refuses what a page hides. */
export function useAccess() {
    const page = usePage();
    const access = computed(() => page.props.auth);
    const teamRoles = computed(() =>
        access.value.roles.filter((role) => role !== 'member'),
    );

    return {
        can: (permission: Permission) =>
            access.value.permissions.includes(permission),
        /** The owner, the managers and the front desk have the side menu. */
        isStaff: computed(() =>
            teamRoles.value.some((role) => role !== 'instructor'),
        ),
        needsTwoFactor: computed(() =>
            teamRoles.value.some((role) => ['owner', 'manager'].includes(role)),
        ),
        /** It is empty for an owner, who has all locations. */
        ownLocationIds: computed(() =>
            access.value.locations.map(({ id }) => id),
        ),
        /** It is empty for a member who does not work in the studio. */
        roleNames: computed(() => roleNames(teamRoles.value)),
        locationNames: computed(() =>
            locationNames(
                teamRoles.value,
                access.value.locations.map(({ id }) => id),
                access.value.locations,
            ),
        ),
    };
}
