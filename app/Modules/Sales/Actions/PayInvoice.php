<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Credits\Actions\AddCredits;
use App\Modules\Sales\Data\PayInvoiceRefusal;
use App\Modules\Sales\Models\Invoice;
use App\Support\LocalDay;
use App\Support\Refusal;
use Illuminate\Support\Facades\DB;

/**
 * Payments calls this when the full amount is there. The credits start on the payment day.
 */
final readonly class PayInvoice
{
    public function __construct(private AddCredits $addCredits) {}

    /**
     * @param  int|null  $userId  null when the application records the payment
     *
     * @throws Refusal
     */
    public function handle(int $invoiceId, LocalDay $paidOn, ?int $userId): void
    {
        DB::transaction(function () use ($invoiceId, $paidOn, $userId): void {
            // The condition is in the same command, so that only one of two payments at the same time can continue.
            $isPaidNow = Invoice::query()->whereKey($invoiceId)->whereNull('paid_on')->update(['paid_on' => (string) $paidOn]);
            $invoice = Invoice::query()->with('purchase')->findOrFail($invoiceId);

            if ($isPaidNow === 0) {
                throw new Refusal(PayInvoiceRefusal::AlreadyPaid, ['number' => $invoice->number]);
            }

            $product = $invoice->purchase->toDetails();
            $this->addCredits->handle(
                $invoice->purchase_id,
                $product->creditKind,
                $product->credits,
                $paidOn,
                $product->lastValidOn($paidOn),
                $userId,
            );
        });
    }
}
