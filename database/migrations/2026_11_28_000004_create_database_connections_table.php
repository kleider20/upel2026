<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('database_connections', static function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('display_name');
            $table->string('database_path');
            $table->string('status', 20)->default('active');
            $table->boolean('is_active')->default(false);
            $table->boolean('auto_fallback')->default(true);
            $table->unsignedInteger('priority')->default(0);
            $table->timestamp('last_health_check')->nullable();
            $table->boolean('is_healthy')->default(true);
            $table->text('health_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('database_connections');
    }
};
