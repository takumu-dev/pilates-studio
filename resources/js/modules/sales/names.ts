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

/** For example "Kemang, Dago" or "Semua lokasi". */
export function validLocations(ids: number[], locations: Location[]): string {
    return ids.length === locations.length
        ? t('sales.all_locations')
        : names(ids, locations);
}

/** For example "60 hari, hanya Kemang". */
export function saleTerm(
    { validDays, locationIds }: ProductDetails,
    locations: Location[],
): string {
    return locationIds.length === locations.length
        ? t('sales.sale.term_all', { days: validDays })
        : t('sales.sale.term_only', {
              days: validDays,
              locations: names(locationIds, locations),
          });
}

/** For example "10 kredit grup, 60 hari". */
export function productContents(product: ProductDetails): string {
    return t('sales.products.contents_text', {
        count: product.credits,
        kind: creditKindNames[product.creditKind](),
        days: product.validDays,
    });
}
