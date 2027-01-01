import type { CreditKind, ProductType } from '@/modules/sales/types';

/** The credits of one batch that did not expire. */
export type MemberCredits = {
    id: number;
    /** The product from the time of the sale. */
    name: string;
    productType: ProductType;
    kind: CreditKind;
    locationIds: number[];
    added: number;
    left: number;
    /** For example "2027-01-02". */
    firstValidOn: string;
    lastValidOn: string;
};
