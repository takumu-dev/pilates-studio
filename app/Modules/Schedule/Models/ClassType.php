<?php

declare(strict_types=1);

namespace App\Modules\Schedule\Models;

use App\Modules\Schedule\Data\ClassTypeDetails;
use Database\Factories\Modules\Schedule\Models\ClassTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property int $minutes
 */
#[Fillable(['name', 'minutes'])]
final class ClassType extends Model
{
    /** @use HasFactory<ClassTypeFactory> */
    use HasFactory;

    public function toDetails(): ClassTypeDetails
    {
        return new ClassTypeDetails($this->name, $this->minutes);
    }
}
