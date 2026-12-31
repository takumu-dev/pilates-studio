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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->index()->constrained();
            $table->bigInteger('amount_rupiah');
            $table->string('method');
            $table->date('received_on');
            // Without a person, the application recorded the payment.
            $table->foreignId('recorded_by_id')->nullable()->index()->constrained('users');
            $table->timestamp('created_at');
        });

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION refuse_payment_change() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'A recorded payment never changes.'
                    USING ERRCODE = 'restrict_violation';
            END
            $$;

            CREATE TRIGGER payments_never_change
                BEFORE UPDATE OR DELETE OR TRUNCATE ON payments
                FOR EACH STATEMENT EXECUTE FUNCTION refuse_payment_change();
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        DB::unprepared('DROP FUNCTION IF EXISTS refuse_payment_change()');
    }
};
