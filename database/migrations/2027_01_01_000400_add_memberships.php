<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Before this change, each product was a package. A check also accepts NULL, so each rule about
        // the valid days says first if there is a number.
        DB::unprepared(<<<'SQL'
            ALTER TABLE products ADD COLUMN type varchar(255) NOT NULL DEFAULT 'package';
            ALTER TABLE products
                ALTER COLUMN type DROP DEFAULT,
                ALTER COLUMN valid_days DROP NOT NULL,
                DROP CONSTRAINT products_terms_are_possible,
                ADD CONSTRAINT products_terms_are_possible CHECK (
                    credits > 0 AND price_rupiah >= 0 AND (
                        (type = 'package' AND valid_days IS NOT NULL AND valid_days > 0)
                        OR (type = 'membership' AND valid_days IS NULL AND credit_kind = 'group')
                    )
                );

            ALTER TABLE purchases ADD COLUMN product_type varchar(255) NOT NULL DEFAULT 'package';
            ALTER TABLE purchases
                ALTER COLUMN product_type DROP DEFAULT,
                ALTER COLUMN valid_days DROP NOT NULL,
                ADD CONSTRAINT purchases_terms_are_possible CHECK (
                    credits > 0 AND price_rupiah >= 0 AND (
                        (product_type = 'package' AND valid_days IS NOT NULL AND valid_days > 0)
                        OR (product_type = 'membership' AND valid_days IS NULL AND credit_kind = 'group')
                    )
                );
            SQL);
    }

    public function down(): void
    {
        // The old version has no memberships. Each of them becomes a package of 30 days.
        DB::unprepared(<<<'SQL'
            ALTER TABLE purchases DROP CONSTRAINT purchases_terms_are_possible;
            UPDATE purchases SET valid_days = 30 WHERE valid_days IS NULL;
            ALTER TABLE purchases ALTER COLUMN valid_days SET NOT NULL, DROP COLUMN product_type;

            ALTER TABLE products DROP CONSTRAINT products_terms_are_possible;
            UPDATE products SET valid_days = 30 WHERE valid_days IS NULL;
            ALTER TABLE products
                ALTER COLUMN valid_days SET NOT NULL,
                DROP COLUMN type,
                ADD CONSTRAINT products_terms_are_possible CHECK (credits > 0 AND valid_days > 0 AND price_rupiah >= 0);
            SQL);
    }
};
