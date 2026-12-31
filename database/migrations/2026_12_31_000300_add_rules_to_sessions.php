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
        Schema::table('class_types', function (Blueprint $table) {
            // The usual length. A session has its own start and end.
            $table->unsignedSmallInteger('minutes')->nullable();
            $table->unique('name');
        });

        Schema::table('sessions', function (Blueprint $table) {
            $table->string('kind')->default('group');
            $table->timestamp('cancelled_at')->nullable();
            // Each saved change adds one. A form with an old number shows old values, and cannot save them.
            $table->unsignedInteger('version')->default(1);
        });

        DB::unprepared(<<<'SQL'
            -- Until now, each class had this length.
            UPDATE class_types SET minutes = 50;
            ALTER TABLE class_types ALTER COLUMN minutes SET NOT NULL;
            ALTER TABLE class_types ADD CONSTRAINT class_types_length_is_possible CHECK (minutes BETWEEN 1 AND 1440);

            ALTER TABLE sessions ADD CONSTRAINT sessions_kind_is_known CHECK (kind IN ('group', 'private'));
            ALTER TABLE sessions ADD CONSTRAINT sessions_end_is_after_start CHECK (ends_at > starts_at);

            -- An index of this type cannot compare numbers without the extension.
            CREATE EXTENSION IF NOT EXISTS btree_gist;

            -- A range contains its start but not its end, so one session can start when a different one ends.
            ALTER TABLE sessions ADD CONSTRAINT sessions_one_at_a_time_for_an_instructor
                EXCLUDE USING gist (instructor_id WITH =, tsrange(starts_at, ends_at) WITH &&)
                WHERE (cancelled_at IS NULL);
            ALTER TABLE sessions ADD CONSTRAINT sessions_one_group_class_at_a_time_in_a_room
                EXCLUDE USING gist (room_id WITH =, tsrange(starts_at, ends_at) WITH &&)
                WHERE (cancelled_at IS NULL AND kind = 'group');
            SQL);
    }

    public function down(): void
    {
        // The extension stays, because a different table can use it.
        DB::unprepared(<<<'SQL'
            ALTER TABLE sessions DROP CONSTRAINT sessions_one_group_class_at_a_time_in_a_room;
            ALTER TABLE sessions DROP CONSTRAINT sessions_one_at_a_time_for_an_instructor;
            ALTER TABLE sessions DROP CONSTRAINT sessions_end_is_after_start;
            ALTER TABLE sessions DROP CONSTRAINT sessions_kind_is_known;
            ALTER TABLE class_types DROP CONSTRAINT class_types_length_is_possible;
            SQL);

        Schema::dropColumns('sessions', ['kind', 'cancelled_at', 'version']);

        Schema::table('class_types', function (Blueprint $table) {
            $table->dropUnique(['name']);
            $table->dropColumn('minutes');
        });
    }
};
