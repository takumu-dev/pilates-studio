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
        // An invoice number starts with the code of the location, and a number is never used again.
        // So a code stays with its first location, also after that location gets a new code.
        Schema::create('used_invoice_codes', function (Blueprint $table) {
            $table->string('code')->primary();
            $table->foreignId('location_id')->constrained();
        });

        DB::unprepared(<<<'SQL'
            INSERT INTO used_invoice_codes (code, location_id) SELECT invoice_code, id FROM locations;

            CREATE OR REPLACE FUNCTION keep_used_invoice_code() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF NOT EXISTS (
                    SELECT FROM used_invoice_codes WHERE code = NEW.invoice_code AND location_id = NEW.id
                ) THEN
                    -- The primary key refuses the code of a different location.
                    INSERT INTO used_invoice_codes (code, location_id) VALUES (NEW.invoice_code, NEW.id);
                END IF;

                RETURN NULL;
            END
            $$;

            CREATE TRIGGER locations_keep_used_invoice_code
                AFTER INSERT OR UPDATE OF invoice_code ON locations
                FOR EACH ROW EXECUTE FUNCTION keep_used_invoice_code();
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TRIGGER locations_keep_used_invoice_code ON locations;
            DROP FUNCTION keep_used_invoice_code();
            SQL);

        Schema::drop('used_invoice_codes');
    }
};
