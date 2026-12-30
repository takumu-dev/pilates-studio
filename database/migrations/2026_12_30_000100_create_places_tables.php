<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('address');
            $table->string('time_zone');
            $table->string('tax_name');
            $table->unsignedSmallInteger('tax_rate_percent');
            $table->timestamps();
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->index()->constrained();
            $table->string('name');
            $table->unsignedSmallInteger('rows');
            $table->unsignedSmallInteger('columns');
            $table->timestamps();
        });

        Schema::create('spots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained();
            $table->string('kind');
            $table->string('label');
            $table->unsignedSmallInteger('row');
            $table->unsignedSmallInteger('column');
            $table->timestamps();

            $table->unique(['room_id', 'row', 'column']);
            $table->unique(['room_id', 'label']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spots');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('locations');
    }
};
