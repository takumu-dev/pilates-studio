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
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable();
            // An invited person has no password until this person accepts the invitation.
            $table->string('password')->nullable()->change();
            $table->timestamp('invited_at')->nullable();
        });

        Schema::create('role_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('users')->cascadeOnDelete();
            $table->string('role');
            $table->timestamps();
            $table->unique(['person_id', 'role']);
        });

        Schema::create('own_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('location_id')->index()->constrained();
            $table->timestamps();
            $table->unique(['person_id', 'location_id']);
        });

        Schema::create('changes', function (Blueprint $table) {
            $table->id();
            $table->string('kind');
            // Without a person, the application made the change, for example with a command.
            $table->foreignId('changed_by_id')->nullable()->index()->constrained('users');
            $table->foreignId('person_id')->nullable()->index()->constrained('users');
            $table->jsonb('old_value');
            $table->jsonb('new_value');
            $table->timestamp('created_at');
        });

        DB::unprepared(<<<'SQL'
            ALTER TABLE role_assignments ADD CONSTRAINT role_assignments_role_is_known
                CHECK (role IN ('owner', 'manager', 'front_desk', 'instructor', 'member'));

            -- Until now, each account could book.
            INSERT INTO role_assignments (person_id, role, created_at, updated_at)
                SELECT id, 'member', now(), now() FROM users;

            CREATE OR REPLACE FUNCTION refuse_history_change() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'The history never changes.'
                    USING ERRCODE = 'restrict_violation';
            END
            $$;

            CREATE TRIGGER changes_never_change
                BEFORE UPDATE OR DELETE OR TRUNCATE ON changes
                FOR EACH STATEMENT EXECUTE FUNCTION refuse_history_change();
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('changes');
        Schema::dropIfExists('own_locations');
        Schema::dropIfExists('role_assignments');
        DB::unprepared('DROP FUNCTION IF EXISTS refuse_history_change()');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'invited_at']);
        });
    }
};
