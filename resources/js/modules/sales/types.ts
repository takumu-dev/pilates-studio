export type CreditKind = 'group' | 'private';

export type ProductDetails = {
    name: string;
    creditKind: CreditKind;
    credits: number;
    validDays: number;
    /** In rupiah, with the tax. */
    price: number;
    locationIds: number[];
};

export type Product = {
    id: number;
    details: ProductDetails;
    isOnSale: boolean;
};

/** A day is at the location of the sale, for example "2027-01-02". */
export type SaleOffer = {
    product: Product;
    tax: number;
    firstValidOn: string;
    lastValidOn: string;
    /** The sale sends this back, and stops when the product is different by then. */
    terms: string;
};

export type Invoice = {
    id: number;
    number: string;
    memberId: number;
    locationId: number;
    issuedOn: string;
    total: number;
    taxName: string;
    taxRatePercent: number;
    tax: number;
    /** The terms from the time of the sale. */
    product: ProductDetails;
    paidOn: string | null;
    lastValidOn: string | null;
};

export type PaymentMethod = 'front_desk';

export type Payment = {
    amount: number;
    method: PaymentMethod;
    receivedOn: string;
    recordedAt: string;
    recordedBy: string | null;
};

/** A new thing has no old value. */
type Nothing = never[];

export type ProductSaleValue = { name: string; isOnSale: boolean };

export type SalesChange =
    | {
          kind: 'product';
          oldValue: ProductDetails | Nothing;
          newValue: ProductDetails;
      }
    | {
          kind: 'product_sale';
          oldValue: ProductSaleValue;
          newValue: ProductSaleValue;
      }
    | {
          kind: 'sale';
          oldValue: Nothing;
          newValue: {
              invoice: string;
              product: string;
              total: number;
              locationId: number;
          };
      }
    | {
          kind: 'payment';
          oldValue: Nothing;
          newValue: {
              invoice: string;
              amount: number;
              method: PaymentMethod;
              receivedOn: string;
          };
      };
