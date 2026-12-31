<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Each saved change adds one. A form with an old number shows old values, and cannot save them.
        foreach (['locations', 'rooms'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedInteger('version')->default(1);
            });
        }
    }

    public function down(): void
    {
        Schema::dropColumns('rooms', 'version');
        Schema::dropColumns('locations', 'version');
    }
};
