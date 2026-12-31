<?php

declare(strict_types=1);

namespace App\Modules\Sales\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The last invoice number of a location in a year.
 *
 * @property int $id
 * @property int $location_id
 * @property int $year
 * @property int $last_number
 */
final class InvoiceCounter extends Model
{
    #[\Override]
    public $timestamps = false;
}
