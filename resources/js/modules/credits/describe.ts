import { t } from '@/lib/texts';
import type { MemberCredits } from '@/modules/credits/types';
import type { Location } from '@/modules/places/types';
import {
    creditKindNames,
    isValidEverywhere,
    productName,
    validLocations,
} from '@/modules/sales/names';
import type { CreditKind } from '@/modules/sales/types';

/** The credits of this kind that the member can still use. */
export function countCredits(
    credits: MemberCredits[],
    kind: CreditKind,
): number {
    return credits
        .filter((batch) => batch.kind === kind)
        .reduce((sum, { left }) => sum + left, 0);
}

/** The product that the credits come from, for example "Membership 8 Kelas". */
export function creditsName({ productType, name }: MemberCredits): string {
    return productName({ type: productType, name });
}

/** For example "grup, hanya Kemang". */
export function creditTerm(
    { kind, locationIds }: MemberCredits,
    locations: Location[],
): string {
    const name = creditKindNames[kind]();

    return isValidEverywhere(locationIds, locations)
        ? t('credits.valid_all', { kind: name })
        : t('credits.valid_only', {
              kind: name,
              locations: validLocations(locationIds, locations),
          });
}
