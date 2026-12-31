<?php

declare(strict_types=1);

namespace App\Modules\Payments\Data;

use App\Support\LocalDay;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;

final readonly class PaymentData
{
    /**
     * @param  LocalDay  $receivedOn  the day that the money arrived
     * @param  int|null  $recordedById  null when the application recorded the payment
     */
    public function __construct(
        public Rupiah $amount,
        public PaymentMethod $method,
        public LocalDay $receivedOn,
        public ?int $recordedById,
        public CarbonImmutable $recordedAt,
    ) {}
}
