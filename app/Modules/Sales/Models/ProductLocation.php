<?php

declare(strict_types=1);

namespace App\Modules\Sales\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A location where the credits of a product are valid.
 *
 * @property int $product_id
 * @property int $location_id
 */
#[Fillable(['location_id'])]
final class ProductLocation extends Model
{
    #[\Override]
    public $timestamps = false;
}
