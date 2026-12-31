<?php

declare(strict_types=1);

namespace App\Modules\Messages\Data;

use App\Support\Rupiah;

/**
 * An email about one invoice. Its button opens the invoice, after the sign-in.
 */
final readonly class InvoiceMessage implements Message
{
    public function __construct(
        private MessageKind $kind,
        private int $invoiceId,
        private string $number,
        private Rupiah $total,
    ) {}

    #[\Override]
    public function kind(): MessageKind
    {
        return $this->kind;
    }

    #[\Override]
    public function values(): array
    {
        return ['number' => $this->number, 'total' => (string) $this->total];
    }

    #[\Override]
    public function link(): string
    {
        return route('invoices.show', $this->invoiceId);
    }

    #[\Override]
    public function isUseful(string $address): bool
    {
        return true;
    }
}
