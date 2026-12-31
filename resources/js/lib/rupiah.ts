const number = new Intl.NumberFormat('id-ID');

/** For example "Rp2.250.000", in all languages, because emails and printed invoices have the same form. */
export function rupiah(amount: number): string {
    return `Rp${number.format(amount)}`;
}
