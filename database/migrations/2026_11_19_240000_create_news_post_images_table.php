<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Galería de imágenes de las noticias, con portada y orden configurables.
     */
    public function up(): void
    {
        Schema::create('news_post_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('news_post_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name');
            $table->unsignedInteger('size_kb');
            $table->boolean('is_cover')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['news_post_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_post_images');
    }
};
