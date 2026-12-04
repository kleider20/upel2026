<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('nucleo_move_operations', function (Blueprint $table) {
            $table->unsignedBigInteger('old_nucleo_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('nucleo_move_operations', function (Blueprint $table) {
            $table->unsignedBigInteger('old_nucleo_id')->nullable(false)->change();
        });
    }
};
