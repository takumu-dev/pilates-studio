import { dayText } from '@/lib/localTime';
import { rupiah } from '@/lib/rupiah';
import { t } from '@/lib/texts';
import type { Location } from '@/modules/places/types';
import {
    paymentMethodNames,
    productContents,
    validLocations,
} from '@/modules/sales/names';
import type { ProductSaleValue, SalesChange } from '@/modules/sales/types';

const saleState = ({ isOnSale }: ProductSaleValue) =>
    isOnSale ? t('sales.products.on_sale') : t('sales.products.not_on_sale');

/** The values of a change in the history, for example "KMG-2027-0001, 10 Kelas, Rp2.250.000, Kemang". */
export function describeSalesChange(
    change: SalesChange,
    time: 'oldValue' | 'newValue',
    locations: Location[],
): string {
    if (change.kind === 'product_sale') {
        return saleState(change[time]);
    }

    const value = change[time];

    if (Array.isArray(value)) {
        return '–';
    }

    if ('creditKind' in value) {
        return [
            value.name,
            productContents(value),
            validLocations(value.locationIds, locations),
            rupiah(value.price),
        ].join(', ');
    }

    if ('product' in value) {
        const location = locations.find(({ id }) => id === value.locationId);

        return [
            value.invoice,
            value.product,
            rupiah(value.total),
            location?.name,
        ].join(', ');
    }

    return [
        value.invoice,
        rupiah(value.amount),
        paymentMethodNames[value.method](),
        dayText(value.receivedOn),
    ].join(', ');
}
