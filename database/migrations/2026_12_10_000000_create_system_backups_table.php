<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_backups', static function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('disk', 50);
            $table->string('path');
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('origin', 20); // manual|automatic
            $table->string('status', 20); // completed|failed
            $table->text('error_message')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('origin');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_backups');
    }
};
