import { dayText } from '@/lib/localTime';
import { rupiah } from '@/lib/rupiah';
import { t } from '@/lib/texts';
import type { Location } from '@/modules/places/types';
import {
    locationName,
    paymentMethodNames,
    productContents,
    productName,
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
            productName(value),
            productContents(value),
            validLocations(value.locationIds, locations),
            rupiah(value.price),
        ].join(', ');
    }

    if ('product' in value) {
        return [
            value.invoice,
            productName({ type: value.productType, name: value.product }),
            rupiah(value.total),
            locationName(value.locationId, locations),
        ].join(', ');
    }

    return [
        value.invoice,
        rupiah(value.amount),
        paymentMethodNames[value.method](),
        dayText(value.receivedOn),
    ].join(', ');
}
