<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('system_backups', static function (Blueprint $table): void {
            $table->string('type', 30)->default('database')->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('system_backups', static function (Blueprint $table): void {
            $table->dropColumn('type');
        });
    }
};
