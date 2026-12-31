<?php

declare(strict_types=1);

namespace App\Modules\Credits\Actions;

use App\Modules\Credits\Data\CreditEntryType;
use App\Modules\Credits\Data\CreditKind;
use App\Modules\Credits\Data\UseCreditRefusal;
use App\Modules\Credits\Models\CreditEntry;
use App\Modules\Credits\Queries\FindCreditToUse;
use App\Modules\Sales\Actions\LockPurchases;
use App\Support\LocalDay;
use App\Support\Refusal;
use Illuminate\Support\Facades\DB;

final readonly class UseCredit
{
    public function __construct(
        private LockPurchases $lockPurchases,
        private FindCreditToUse $findCreditToUse,
    ) {}

    /**
     * @param  int  $userId  the member, or the staff user who does this for the member
     * @param  LocalDay  $day  the day of the session at its location
     * @return int the number of the entry. ReturnCredit needs it.
     *
     * @throws Refusal
     */
    public function handle(int $userId, int $memberId, CreditKind $kind, int $locationId, LocalDay $day): int
    {
        return DB::transaction(function () use ($userId, $memberId, $kind, $locationId, $day): int {
            // The search comes after the lock, so that it has the entries of a request that was faster.
            $this->lockPurchases->handle($memberId);
            $credits = $this->findCreditToUse->get($memberId, $kind, $locationId, $day)
                ?? throw new Refusal(UseCreditRefusal::NoCredit);

            return CreditEntry::query()->create([
                'credit_batch_id' => $credits->id,
                'type' => CreditEntryType::Used,
                'amount' => -1,
                'made_by_id' => $userId,
            ])->id;
        });
    }
}
