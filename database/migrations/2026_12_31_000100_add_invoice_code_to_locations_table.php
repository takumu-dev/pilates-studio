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
        Schema::table('locations', function (Blueprint $table) {
            $table->string('invoice_code')->nullable()->unique();
        });

        DB::unprepared(<<<'SQL'
            -- Until the owner selects a code, a location has its number.
            UPDATE locations SET invoice_code = 'L' || id;
            ALTER TABLE locations ALTER COLUMN invoice_code SET NOT NULL;

            ALTER TABLE locations ADD CONSTRAINT locations_time_zone_is_in_indonesia
                CHECK (time_zone IN ('Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'));
            ALTER TABLE locations ADD CONSTRAINT locations_tax_rate_is_a_percentage
                CHECK (tax_rate_percent BETWEEN 0 AND 100);
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE locations DROP CONSTRAINT locations_tax_rate_is_a_percentage;
            ALTER TABLE locations DROP CONSTRAINT locations_time_zone_is_in_indonesia;
            SQL);

        Schema::table('locations', function (Blueprint $table) {
            $table->dropColumn('invoice_code');
        });
    }
};
