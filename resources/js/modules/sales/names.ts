import { t } from '@/lib/texts';
import type { Location } from '@/modules/places/types';
import type {
    CreditKind,
    PaymentMethod,
    ProductDetails,
} from '@/modules/sales/types';

export const creditKindNames: Record<CreditKind, () => string> = {
    group: () => t('sales.group'),
    private: () => t('sales.private'),
};

export const paymentMethodNames: Record<PaymentMethod, () => string> = {
    front_desk: () => t('payments.front_desk'),
};

function names(ids: number[], locations: Location[]): string {
    return locations
        .filter(({ id }) => ids.includes(id))
        .map(({ name }) => name)
        .join(', ');
}

/** An empty text when the location does not exist. */
export function locationName(id: number, locations: Location[]): string {
    return names([id], locations);
}

export function isValidEverywhere(
    ids: number[],
    locations: Location[],
): boolean {
    return ids.length === locations.length;
}

/** For example "Kemang, Dago" or "Semua lokasi". */
export function validLocations(ids: number[], locations: Location[]): string {
    return isValidEverywhere(ids, locations)
        ? t('sales.all_locations')
        : names(ids, locations);
}

/** For example "10 Kelas" for a package, and "Membership 8 Kelas" for a membership. */
export function productName({
    type,
    name,
}: Pick<ProductDetails, 'type' | 'name'>): string {
    return type === 'membership' ? t('sales.membership_name', { name }) : name;
}

/** For example "60 hari, hanya Kemang", or "Hanya Kemang" for a membership. */
export function saleTerm(
    { validDays, locationIds }: ProductDetails,
    locations: Location[],
): string {
    if (validDays === null) {
        return isValidEverywhere(locationIds, locations)
            ? t('sales.all_locations')
            : t('sales.only_locations', {
                  locations: names(locationIds, locations),
              });
    }

    return isValidEverywhere(locationIds, locations)
        ? t('sales.sale.term_all', { days: validDays })
        : t('sales.sale.term_only', {
              days: validDays,
              locations: names(locationIds, locations),
          });
}

/** For example "10 kredit grup, 60 hari" or "8 kredit grup per bulan". */
export function productContents(product: ProductDetails): string {
    if (product.validDays === null) {
        return t('sales.products.contents_month', {
            count: product.credits,
            kind: creditKindNames[product.creditKind](),
        });
    }

    return t('sales.products.contents_text', {
        count: product.credits,
        kind: creditKindNames[product.creditKind](),
        days: product.validDays,
    });
}
