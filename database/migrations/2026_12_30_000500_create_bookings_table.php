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
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained();
            $table->foreignId('spot_id')->index()->constrained();
            $table->foreignId('member_id')->index()->constrained('users');
            $table->string('state');
            $table->timestamps();
        });

        // A cancelled booking is not active: its spot is free, and the member can book again.
        DB::unprepared(<<<'SQL'
            CREATE UNIQUE INDEX bookings_one_active_for_a_spot ON bookings (session_id, spot_id)
                WHERE state IN ('booked', 'attended', 'no_show');
            CREATE UNIQUE INDEX bookings_one_active_for_a_member ON bookings (session_id, member_id)
                WHERE state IN ('booked', 'attended', 'no_show');
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
