<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega la visibilidad de la noticia y el índice de publicación.
     */
    public function up(): void
    {
        Schema::table('news_posts', function (Blueprint $table): void {
            $table->string('visibility', 20)
                ->default('public')
                ->after('is_active');
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::table('news_posts', function (Blueprint $table): void {
            $table->dropIndex(['date']);
            $table->dropColumn('visibility');
        });
    }
};
