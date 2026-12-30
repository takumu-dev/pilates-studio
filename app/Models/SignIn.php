<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * A device on which a user is signed in. Laravel writes these rows.
 *
 * @property string $id
 * @property int|null $user_id
 */
#[Table('sign_ins', keyType: 'string', incrementing: false, timestamps: false)]
final class SignIn extends Model {}
