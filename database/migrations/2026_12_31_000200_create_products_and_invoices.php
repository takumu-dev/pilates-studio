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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('credit_kind');
            $table->unsignedSmallInteger('credits');
            $table->unsignedSmallInteger('valid_days');
            $table->bigInteger('price_rupiah');
            $table->boolean('is_on_sale')->default(true);
            $table->timestamps();
        });

        Schema::create('product_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('location_id')->index()->constrained();
            $table->unique(['product_id', 'location_id']);
        });

        // A purchase has its own copy of the terms, because the product can change later.
        Schema::table('purchases', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->index()->constrained();
            $table->foreignId('location_id')->nullable()->index()->constrained();
            $table->string('product_name')->nullable();
            $table->string('credit_kind')->nullable();
            $table->unsignedSmallInteger('credits')->nullable();
            $table->unsignedSmallInteger('valid_days')->nullable();
            $table->bigInteger('price_rupiah')->nullable();
            // The number of the form. The same form cannot make a second sale.
            $table->uuid('sale_key')->nullable()->unique();
        });

        Schema::create('purchase_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained();
            $table->foreignId('location_id')->index()->constrained();
            $table->unique(['purchase_id', 'location_id']);
        });

        Schema::create('invoice_counters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number');
            $table->unique(['location_id', 'year']);
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->index()->constrained();
            $table->foreignId('location_id')->index()->constrained();
            $table->string('number')->unique();
            $table->date('issued_on');
            $table->bigInteger('total_rupiah');
            $table->string('tax_name');
            $table->unsignedSmallInteger('tax_rate_percent');
            $table->bigInteger('tax_rupiah');
            $table->date('paid_on')->nullable();
            $table->timestamps();
        });

        DB::unprepared(<<<'SQL'
            -- Before this change, only the demo data had purchases. They get a product without a price.
            INSERT INTO products (name, credit_kind, credits, valid_days, price_rupiah, is_on_sale)
                SELECT 'Paket', 'group', 1, 30, 0, false WHERE EXISTS (SELECT FROM purchases);
            UPDATE purchases SET product_id = (SELECT min(id) FROM products), location_id = (SELECT min(id) FROM locations),
                product_name = 'Paket', credit_kind = 'group', credits = 1, valid_days = 30, price_rupiah = 0;
            INSERT INTO purchase_locations (purchase_id, location_id)
                SELECT purchases.id, locations.id FROM purchases CROSS JOIN locations;

            ALTER TABLE purchases
                ALTER COLUMN product_id SET NOT NULL,
                ALTER COLUMN location_id SET NOT NULL,
                ALTER COLUMN product_name SET NOT NULL,
                ALTER COLUMN credit_kind SET NOT NULL,
                ALTER COLUMN credits SET NOT NULL,
                ALTER COLUMN valid_days SET NOT NULL,
                ALTER COLUMN price_rupiah SET NOT NULL;

            ALTER TABLE products ADD CONSTRAINT products_terms_are_possible
                CHECK (credits > 0 AND valid_days > 0 AND price_rupiah >= 0);
            ALTER TABLE invoices ADD CONSTRAINT invoices_amounts_are_possible
                CHECK (tax_rupiah BETWEEN 0 AND total_rupiah);

            CREATE OR REPLACE FUNCTION refuse_invoice_change() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF TG_OP = 'UPDATE' AND OLD.paid_on IS NULL
                    AND to_jsonb(NEW) - ARRAY['paid_on', 'updated_at'] = to_jsonb(OLD) - ARRAY['paid_on', 'updated_at'] THEN
                    RETURN NEW;
                END IF;

                RAISE EXCEPTION 'An invoice never changes. Only the payment day comes later, one time.'
                    USING ERRCODE = 'restrict_violation';
            END
            $$;

            CREATE TRIGGER invoices_never_change
                BEFORE UPDATE OR DELETE ON invoices
                FOR EACH ROW EXECUTE FUNCTION refuse_invoice_change();
            CREATE TRIGGER invoices_stay
                BEFORE TRUNCATE ON invoices
                FOR EACH STATEMENT EXECUTE FUNCTION refuse_invoice_change();
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('invoice_counters');
        Schema::dropIfExists('purchase_locations');
        DB::unprepared('DROP FUNCTION IF EXISTS refuse_invoice_change()');

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_id');
            $table->dropConstrainedForeignId('location_id');
            $table->dropColumn(['product_name', 'credit_kind', 'credits', 'valid_days', 'price_rupiah', 'sale_key']);
        });

        Schema::dropIfExists('product_locations');
        Schema::dropIfExists('products');
    }
};
