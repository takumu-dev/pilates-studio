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
     * @param  string  $seenTerms  the fingerprint of the product on the page, for which the member paid
     * @param  string  $saleKey  the same for each try to send one form
     * @return int the number of the invoice in the database
     *
     * @throws Refusal
     */
    public function handle(int $userId, int $memberId, int $productId, int $locationId, string $seenTerms, string $saleKey): int
    {
        if (! $this->findAccess->get($userId)->may(Permission::Sell, $locationId)) {
            throw new Refusal(SellProductRefusal::NotOwnLocation);
        }

        $this->refuseSecondSale($saleKey);

        try {
            return DB::transaction(function () use ($userId, $memberId, $productId, $locationId, $seenTerms, $saleKey): int {
                $purchase = $this->makePurchase($memberId, $productId, $locationId, $seenTerms, $saleKey);
                $invoice = $this->issueInvoice->handle($purchase);

                $this->sendMessage->handle($memberId, new InvoiceMessage(MessageKind::Invoice, $invoice->id, $invoice->number, $invoice->total_rupiah));
                $this->recordChange->handle(ChangeKind::Sale, $userId, $memberId, [], [
                    'invoice' => $invoice->number,
                    'product' => $purchase->product_name,
                    'productType' => $purchase->product_type,
                    'total' => $invoice->total_rupiah,
                    'locationId' => $locationId,
                ]);
                $this->recordPayment->handle($userId, $invoice->id, PaymentMethod::FrontDesk);

                return $invoice->id;
            });
        } catch (UniqueConstraintViolationException $error) {
            // The same form arrived two times at the same time.
            $this->refuseSecondSale($saleKey);

            throw $error;
        }
    }

    /**
     * The network can lose the answer, and the user then sends the same form again. This check is before
     * all checks of the product: the user must see that the sale is recorded, also when the product
     * changed after it.
     *
     * @throws Refusal
     */
    private function refuseSecondSale(string $saleKey): void
    {
        $number = Invoice::query()->whereHas('purchase', fn ($query) => $query->where('sale_key', $saleKey))->value('number');

        if (is_string($number)) {
            throw new Refusal(SellProductRefusal::AlreadySold, ['number' => $number]);
        }
    }

    /**
     * @throws Refusal
     */
    private function makePurchase(int $memberId, int $productId, int $locationId, string $seenTerms, string $saleKey): Purchase
    {
        $product = Product::query()->findOrFail($productId);
        $terms = $product->toDetails();

        if (! $product->is_on_sale) {
            throw new Refusal(SellProductRefusal::NotOnSale, ['product' => $product->name]);
        }

        if ($terms->fingerprint() !== $seenTerms) {
            throw new Refusal(SellProductRefusal::ProductChanged, ['product' => $product->name]);
        }

        $purchase = Purchase::query()->create([
            'member_id' => $memberId,
            'product_id' => $product->id,
            'location_id' => $locationId,
            'product_name' => $terms->name,
            'product_type' => $terms->type,
            'credit_kind' => $terms->creditKind,
            'credits' => $terms->credits,
            'valid_days' => $terms->validDays,
            'price_rupiah' => $terms->price,
            'sale_key' => $saleKey,
        ]);
        $purchase->locations()->createMany(array_map(
            fn (int $id): array => ['location_id' => $id],
            $terms->locationIds,
        ));

        return $purchase;
    }
}
