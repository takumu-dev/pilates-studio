import { usePage } from '@inertiajs/vue3';
import { t } from '@/lib/texts';
import type { Role } from '@/modules/people/types';
import type { Location } from '@/modules/places/types';

const names: Record<Role, () => string> = {
    owner: () => t('people.roles.owner'),
    manager: () => t('people.roles.manager'),
    front_desk: () => t('people.roles.front_desk'),
    instructor: () => t('people.roles.instructor'),
    member: () => t('people.roles.member'),
};

/** For example "Resepsionis, Instruktur". */
export function roleNames(roles: Role[]): string {
    return roles.map((role) => names[role]()).join(', ');
}

/** For a sentence, for example "pemilik dan manajer". */
export function rolesInSentence(
    roles: Role[],
    type: 'conjunction' | 'disjunction' = 'conjunction',
): string {
    const { locale } = usePage().props;

    return new Intl.ListFormat(locale, { type }).format(
        roles.map((role) => names[role]().toLocaleLowerCase(locale)),
    );
}

/** For example "Kemang, Dago". An owner has all locations. */
export function locationNames(
    roles: Role[],
    ids: number[],
    locations: Location[],
): string {
    return roles.includes('owner')
        ? t('people.all_locations')
        : locations
              .filter(({ id }) => ids.includes(id))
              .map(({ name }) => name)
              .join(', ');
}
