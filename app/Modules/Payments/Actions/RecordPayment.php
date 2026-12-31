<?php

declare(strict_types=1);

namespace App\Modules\Payments\Actions;

use App\Modules\Messages\Actions\SendMessage;
use App\Modules\Messages\Data\InvoiceMessage;
use App\Modules\Messages\Data\MessageKind;
use App\Modules\Payments\Data\PaymentMethod;
use App\Modules\Payments\Data\RecordPaymentRefusal;
use App\Modules\Payments\Models\Payment;
use App\Modules\People\Actions\RecordChange;
use App\Modules\People\Data\ChangeKind;
use App\Modules\People\Data\Permission;
use App\Modules\People\Queries\FindAccess;
use App\Modules\Places\Queries\FindLocalDay;
use App\Modules\Sales\Actions\PayInvoice;
use App\Modules\Sales\Queries\FindInvoice;
use App\Support\Refusal;
use Illuminate\Support\Facades\DB;

/**
 * A staff user got the full amount of an invoice today. The credits of the member start.
 */
final readonly class RecordPayment
{
    public function __construct(
        private FindInvoice $findInvoice,
        private FindAccess $findAccess,
        private FindLocalDay $findLocalDay,
        private PayInvoice $payInvoice,
        private RecordChange $recordChange,
        private SendMessage $sendMessage,
    ) {}

    /**
     * @throws Refusal
     */
    public function handle(int $userId, int $invoiceId, PaymentMethod $method): void
    {
        $invoice = $this->findInvoice->get($invoiceId);

        if (! $this->findAccess->get($userId)->may(Permission::Sell, $invoice->locationId)) {
            throw new Refusal(RecordPaymentRefusal::NotOwnLocation);
        }

        DB::transaction(function () use ($userId, $invoice, $method): void {
            $today = $this->findLocalDay->get($invoice->locationId);

            Payment::query()->create([
                'invoice_id' => $invoice->id,
                'amount_rupiah' => $invoice->total,
                'method' => $method,
                'received_on' => (string) $today,
                'recorded_by_id' => $userId,
            ]);
            $this->payInvoice->handle($invoice->id, $today, $userId);

            $this->recordChange->handle(ChangeKind::Payment, $userId, $invoice->memberId, [], [
                'invoice' => $invoice->number,
                'amount' => $invoice->total,
                'method' => $method,
                'receivedOn' => $today,
            ]);
            $this->sendMessage->handle(
                $invoice->memberId,
                new InvoiceMessage(MessageKind::PaymentReceived, $invoice->id, $invoice->number, $invoice->total),
            );
        });
    }
}
