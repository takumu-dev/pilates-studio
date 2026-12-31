<?php

declare(strict_types=1);

namespace App\Modules\Payments\Queries;

use App\Modules\Payments\Data\PaymentData;
use App\Modules\Payments\Models\Payment;
use App\Support\LocalDay;

final readonly class ListPayments
{
    /**
     * @return list<PaymentData>
     */
    public function get(int $invoiceId): array
    {
        return array_values(Payment::query()
            ->where('invoice_id', $invoiceId)
            ->orderBy('id')
            ->get()
            ->map(fn (Payment $payment): PaymentData => new PaymentData(
                $payment->amount_rupiah,
                $payment->method,
                LocalDay::fromString($payment->received_on),
                $payment->recorded_by_id,
                $payment->created_at,
            ))
            ->all());
    }
}
