<?php

declare(strict_types=1);

namespace App\Modules\Sales\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A location where the credits of a purchase are valid.
 *
 * @property int $purchase_id
 * @property int $location_id
 */
#[Fillable(['location_id'])]
final class PurchaseLocation extends Model
{
    #[\Override]
    public $timestamps = false;
}
