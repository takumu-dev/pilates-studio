<?php

declare(strict_types=1);

namespace App\Modules\Sales\Actions;

use App\Modules\Messages\Actions\SendMessage;
use App\Modules\Messages\Data\InvoiceMessage;
use App\Modules\Messages\Data\MessageKind;
use App\Modules\Payments\Actions\RecordPayment;
use App\Modules\Payments\Data\PaymentMethod;
use App\Modules\People\Actions\RecordChange;
use App\Modules\People\Data\ChangeKind;
use App\Modules\People\Data\Permission;
use App\Modules\People\Queries\FindAccess;
use App\Modules\Sales\Data\SellProductRefusal;
use App\Modules\Sales\Invoices\IssueInvoice;
use App\Modules\Sales\Models\Invoice;
use App\Modules\Sales\Models\Product;
use App\Modules\Sales\Models\Purchase;
use App\Support\Refusal;
use App\Support\Rupiah;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * A sale at the front desk. The member pays at the same time, so the purchase, the invoice, the
 * payment and the credits are one step: all of them are saved, or none.
 */
final readonly class SellProduct
{
    public function __construct(
        private FindAccess $findAccess,
        private IssueInvoice $issueInvoice,
        private SendMessage $sendMessage,
        private RecordChange $recordChange,
        private RecordPayment $recordPayment,
    ) {}

    /**
     * @param  Rupiah  $seenPrice  the price on the page, which the member paid
     * @param  string  $saleKey  the same for each try to send one form
     * @return int the number of the invoice in the database
     *
     * @throws Refusal
     */
    public function handle(int $userId, int $memberId, int $productId, int $locationId, Rupiah $seenPrice, string $saleKey): int
    {
        if (! $this->findAccess->get($userId)->may(Permission::Sell, $locationId)) {
            throw new Refusal(SellProductRefusal::NotOwnLocation);
        }

        try {
            return DB::transaction(function () use ($userId, $memberId, $productId, $locationId, $seenPrice, $saleKey): int {
                $purchase = $this->makePurchase($memberId, $productId, $locationId, $seenPrice, $saleKey);
                $invoice = $this->issueInvoice->handle($purchase);

                $this->sendMessage->handle($memberId, new InvoiceMessage(MessageKind::Invoice, $invoice->id, $invoice->number, $invoice->total_rupiah));
                $this->recordChange->handle(ChangeKind::Sale, $userId, $memberId, [], [
                    'invoice' => $invoice->number,
                    'product' => $purchase->product_name,
                    'total' => $invoice->total_rupiah,
                    'locationId' => $locationId,
                ]);
                $this->recordPayment->handle($userId, $invoice->id, PaymentMethod::FrontDesk);

                return $invoice->id;
            });
        } catch (UniqueConstraintViolationException $error) {
            // The network can lose the answer, and the user then sends the same form again.
            $number = Invoice::query()->whereHas('purchase', fn ($query) => $query->where('sale_key', $saleKey))->value('number');

            throw is_string($number) ? new Refusal(SellProductRefusal::AlreadySold, ['number' => $number]) : $error;
        }
    }

    /**
     * @throws Refusal
     */
    private function makePurchase(int $memberId, int $productId, int $locationId, Rupiah $seenPrice, string $saleKey): Purchase
    {
        // The owner cannot change or stop the product until the sale is complete.
        $product = Product::query()->sharedLock()->findOrFail($productId);

        if (! $product->is_on_sale) {
            throw new Refusal(SellProductRefusal::NotOnSale, ['product' => $product->name]);
        }

        if (! $product->price_rupiah->equals($seenPrice)) {
            throw new Refusal(SellProductRefusal::ProductChanged, ['product' => $product->name]);
        }

        $purchase = Purchase::query()->create([
            'member_id' => $memberId,
            'product_id' => $product->id,
            'location_id' => $locationId,
            'product_name' => $product->name,
            'credit_kind' => $product->credit_kind,
            'credits' => $product->credits,
            'valid_days' => $product->valid_days,
            'price_rupiah' => $product->price_rupiah,
            'sale_key' => $saleKey,
        ]);
        $purchase->locations()->createMany(array_map(
            fn (int $id): array => ['location_id' => $id],
            $product->toDetails()->locationIds,
        ));

        return $purchase;
    }
}
