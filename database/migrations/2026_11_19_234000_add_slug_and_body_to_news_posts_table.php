<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Agrega el enlace amigable y el contenido ampliado de cada noticia.
     */
    public function up(): void
    {
        Schema::table('news_posts', function (Blueprint $table): void {
            $table->string('slug')->nullable()->after('title');
            $table->longText('body')->nullable()->after('excerpt');
        });

        $used = [];

        foreach (DB::table('news_posts')->orderBy('id')->get(['id', 'title']) as $post) {
            $base = Str::slug($post->title) ?: 'noticia-'.$post->id;
            $slug = $base;
            $suffix = 2;

            while (in_array($slug, $used, true)
                || DB::table('news_posts')->where('slug', $slug)->where('id', '!=', $post->id)->exists()
            ) {
                $slug = $base.'-'.$suffix;
                $suffix++;
            }

            DB::table('news_posts')->where('id', $post->id)->update(['slug' => $slug]);
            $used[] = $slug;
        }

        Schema::table('news_posts', function (Blueprint $table): void {
            $table->unique('slug');
        });
    }

    public function down(): void
    {
        Schema::table('news_posts', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'body']);
        });
    }
};
