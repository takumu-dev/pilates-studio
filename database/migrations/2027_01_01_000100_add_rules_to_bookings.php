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
        Schema::create('booking_settings', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('cancel_hours');
            $table->smallInteger('days_ahead');
            $table->integer('version')->default(1);
            $table->timestamps();
        });

        // The settings are valid for all locations, so there is only one row.
        DB::unprepared(<<<'SQL'
            ALTER TABLE booking_settings
                ADD CONSTRAINT booking_settings_has_one_row CHECK (id = 1),
                ADD CONSTRAINT booking_settings_are_possible CHECK (cancel_hours >= 0 AND days_ahead >= 0);
            INSERT INTO booking_settings (id, cancel_hours, days_ahead, created_at, updated_at)
                VALUES (1, 12, 30, now(), now());
            SQL);

        Schema::table('credit_entries', function (Blueprint $table) {
            // The used credit that this entry gives back. One used credit can return only one time.
            $table->foreignId('returns_entry_id')->nullable()->unique()->constrained('credit_entries');
        });

        Schema::table('bookings', function (Blueprint $table) {
            // The used credit that paid for the booking.
            $table->foreignId('credit_entry_id')->nullable()->unique()->constrained();
            // The time limit from the time of the booking.
            $table->smallInteger('cancel_hours')->default(12);
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by_id')->nullable()->index()->constrained('users');
        });

        // Until now, each booking used exactly one credit, and nothing else used a credit. So the
        // first used credit of a member paid for the first booking, and so on.
        DB::unprepared(<<<'SQL'
            UPDATE bookings SET credit_entry_id = used.id
                FROM (
                    SELECT id, member_id, row_number() OVER (PARTITION BY member_id ORDER BY id) AS number
                        FROM bookings
                ) AS made
                JOIN (
                    SELECT credit_entries.id, purchases.member_id,
                            row_number() OVER (PARTITION BY purchases.member_id ORDER BY credit_entries.id) AS number
                        FROM credit_entries
                        JOIN credit_batches ON credit_batches.id = credit_entries.credit_batch_id
                        JOIN purchases ON purchases.id = credit_batches.purchase_id
                        WHERE credit_entries.type = 'used'
                ) AS used ON used.member_id = made.member_id AND used.number = made.number
                WHERE made.id = bookings.id;
            UPDATE bookings SET cancelled_at = updated_at WHERE state LIKE 'cancelled%';

            ALTER TABLE bookings
                ALTER COLUMN credit_entry_id SET NOT NULL,
                ALTER COLUMN cancel_hours DROP DEFAULT,
                ADD CONSTRAINT bookings_cancel_has_a_time
                    CHECK ((state LIKE 'cancelled%') = (cancelled_at IS NOT NULL));
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE bookings DROP CONSTRAINT bookings_cancel_has_a_time');

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('credit_entry_id');
            $table->dropConstrainedForeignId('cancelled_by_id');
            $table->dropColumn(['cancel_hours', 'cancelled_at']);
        });

        Schema::table('credit_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('returns_entry_id');
        });

        Schema::dropIfExists('booking_settings');
    }
};
