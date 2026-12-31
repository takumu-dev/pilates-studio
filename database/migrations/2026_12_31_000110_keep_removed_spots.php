<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            // Each saved change adds one. A page with an old number shows an old room map.
            $table->unsignedInteger('version')->default(1);
        });

        Schema::table('spots', function (Blueprint $table) {
            // An old booking needs its spot, so a removed spot stays in the table.
            $table->timestamp('removed_at')->nullable();
            $table->dropUnique(['room_id', 'row', 'column']);
            $table->dropUnique(['room_id', 'label']);
        });

        DB::unprepared(<<<'SQL'
            CREATE UNIQUE INDEX spots_one_at_a_position ON spots (room_id, "row", "column") WHERE removed_at IS NULL;
            CREATE UNIQUE INDEX spots_one_with_a_label ON spots (room_id, label) WHERE removed_at IS NULL;
            CREATE INDEX spots_room_id_index ON spots (room_id);

            ALTER TABLE spots ADD CONSTRAINT spots_kind_is_known CHECK (kind IN ('reformer', 'mat'));
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE spots DROP CONSTRAINT spots_kind_is_known;

            DROP INDEX spots_room_id_index;
            DROP INDEX spots_one_with_a_label;
            DROP INDEX spots_one_at_a_position;
            SQL);

        Schema::table('spots', function (Blueprint $table) {
            $table->unique(['room_id', 'row', 'column']);
            $table->unique(['room_id', 'label']);
            $table->dropColumn('removed_at');
        });

        Schema::table('rooms', function (Blueprint $table) {
            $table->dropColumn('version');
        });
    }
};
