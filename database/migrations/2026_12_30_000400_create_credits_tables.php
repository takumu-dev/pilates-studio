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
        Schema::create('credit_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->index()->constrained();
            $table->string('kind');
            $table->date('first_valid_on');
            $table->date('last_valid_on');
            $table->timestamps();
        });

        Schema::create('credit_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('credit_batch_id')->index()->constrained();
            $table->string('type');
            // The balance of a batch is the sum of this column. A used credit is -1.
            $table->smallInteger('amount');
            $table->timestamp('created_at');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE credit_entries ADD CONSTRAINT credit_entries_amount_agrees_with_type
                CHECK (amount <> 0 AND (amount > 0) = (type IN ('added', 'returned')));

            CREATE OR REPLACE FUNCTION refuse_credit_entry_change() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'A credit entry never changes. Add a new entry.'
                    USING ERRCODE = 'restrict_violation';
            END
            $$;

            CREATE TRIGGER credit_entries_never_change
                BEFORE UPDATE OR DELETE OR TRUNCATE ON credit_entries
                FOR EACH STATEMENT EXECUTE FUNCTION refuse_credit_entry_change();
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_entries');
        Schema::dropIfExists('credit_batches');
        DB::unprepared('DROP FUNCTION IF EXISTS refuse_credit_entry_change()');
    }
};
