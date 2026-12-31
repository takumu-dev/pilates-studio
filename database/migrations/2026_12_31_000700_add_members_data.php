<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // An account from before this change has no home location. The page of the consent asks for it.
            $table->foreignId('home_location_id')->nullable()->index()->constrained('locations');
        });

        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('privacy_version');
            $table->timestamp('given_at');
            $table->unique(['person_id', 'privacy_version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consents');

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('home_location_id');
        });
    }
};
