<?php

declare(strict_types=1);

namespace App\Modules\Credits\Actions;

use App\Modules\Credits\Data\CreditEntryType;
use App\Modules\Credits\Data\CreditKind;
use App\Modules\Credits\Data\UseCreditRefusal;
use App\Modules\Credits\Models\CreditEntry;
use App\Modules\Sales\Actions\LockPurchases;
use App\Support\Refusal;
use Illuminate\Support\Facades\DB;

final readonly class UseCredit
{
    public function __construct(private LockPurchases $lockPurchases) {}

    /**
     * @throws Refusal
     */
    public function handle(int $memberId, CreditKind $kind): void
    {
        DB::transaction(function () use ($memberId, $kind): void {
            // The sum comes after the lock, so that it has the entries of a request that was faster.
            $batchId = CreditEntry::query()
                ->ofPurchases($this->lockPurchases->handle($memberId), $kind)
                ->groupBy('credit_batch_id')
                ->havingRaw('sum(amount) > 0')
                ->orderBy('credit_batch_id')
                ->value('credit_batch_id');

            if ($batchId === null) {
                throw new Refusal(UseCreditRefusal::NoCredit);
            }

            CreditEntry::query()->create([
                'credit_batch_id' => $batchId,
                'type' => CreditEntryType::Used,
                'amount' => -1,
                'made_by_id' => $memberId,
            ]);
        });
    }
}
