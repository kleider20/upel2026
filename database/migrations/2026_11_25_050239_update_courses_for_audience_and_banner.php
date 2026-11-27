<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Los cursos se ordenan por fecha (más nuevo primero), se ofertan según el
     * grado de instrucción y permiten color o imagen en la tarjeta.
     */
    public function up(): void
    {
        Schema::table('courses', static function (Blueprint $table): void {
            if (! Schema::hasColumn('courses', 'audience')) {
                $table->string('audience')->default('publico')->after('icon');
            }

            if (! Schema::hasColumn('courses', 'color')) {
                $table->string('color')->default('upel')->after('audience');
            }

            if (! Schema::hasColumn('courses', 'image_path')) {
                $table->string('image_path')->nullable()->after('color');
            }

            if (Schema::hasIndex('courses', 'courses_is_active_sort_order_index')) {
                $table->dropIndex('courses_is_active_sort_order_index');
            }

            if (Schema::hasColumn('courses', 'sort_order')) {
                $table->dropColumn('sort_order');
            }
        });
    }

    public function down(): void
    {
        Schema::table('courses', static function (Blueprint $table): void {
            if (! Schema::hasColumn('courses', 'sort_order')) {
                $table->unsignedSmallInteger('sort_order')->default(0)->after('icon');
                $table->index(['is_active', 'sort_order']);
            }

            $table->dropColumn(['audience', 'color', 'image_path']);
        });
    }
};
