<?php

declare(strict_types=1);

namespace App\Modules\People\Models;

use App\Modules\People\Data\Role;
use Carbon\CarbonImmutable;
use Database\Factories\Modules\People\Models\RoleAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $person_id
 * @property Role $role
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['person_id', 'role'])]
final class RoleAssignment extends Model
{
    /** @use HasFactory<RoleAssignmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'role' => Role::class,
        ];
    }
}
