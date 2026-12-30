<?php

declare(strict_types=1);

namespace App\Modules\Sales\Models;

use Database\Factories\Modules\Sales\Models\PurchaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $member_id
 */
#[Fillable(['member_id'])]
final class Purchase extends Model
{
    /** @use HasFactory<PurchaseFactory> */
    use HasFactory;
}
