<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The table "sessions" is for the sessions in a room. The indexes also need a new name, because
// PostgreSQL does not permit two indexes with the same name.
return new class extends Migration
{
    private const array INDEXES = [
        'sessions_pkey' => 'sign_ins_pkey',
        'sessions_user_id_index' => 'sign_ins_user_id_index',
        'sessions_last_activity_index' => 'sign_ins_last_activity_index',
    ];

    public function up(): void
    {
        Schema::rename('sessions', 'sign_ins');
        Schema::table('sign_ins', function (Blueprint $table) {
            foreach (self::INDEXES as $old => $new) {
                $table->renameIndex($old, $new);
            }
        });
    }

    public function down(): void
    {
        Schema::rename('sign_ins', 'sessions');
        Schema::table('sessions', function (Blueprint $table) {
            foreach (self::INDEXES as $old => $new) {
                $table->renameIndex($new, $old);
            }
        });
    }
};
