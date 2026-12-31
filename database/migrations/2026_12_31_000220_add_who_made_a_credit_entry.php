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
        Schema::table('credit_entries', function (Blueprint $table) {
            // Without a person, the application made the entry.
            $table->foreignId('made_by_id')->nullable()->index()->constrained('users');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE credit_batches ADD CONSTRAINT credit_batches_days_are_in_order
                CHECK (first_valid_on <= last_valid_on);
            SQL);
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE credit_batches DROP CONSTRAINT credit_batches_days_are_in_order');

        Schema::table('credit_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('made_by_id');
        });
    }
};
