<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Las noticias sembradas con model events desactivados quedaron sin slug.
     */
    public function up(): void
    {
        $used = DB::table('news_posts')->pluck('slug')->filter()->all();

        foreach (DB::table('news_posts')->whereNull('slug')->orderBy('id')->get(['id', 'title']) as $post) {
            $base = Str::slug($post->title) ?: 'noticia-'.$post->id;
            $slug = $base;
            $suffix = 2;

            while (in_array($slug, $used, true)) {
                $slug = $base.'-'.$suffix;
                $suffix++;
            }

            $used[] = $slug;

            DB::table('news_posts')->where('id', $post->id)->update(['slug' => $slug]);
        }
    }

    public function down(): void
    {
        // No se revierte: los slugs generados son necesarios para las rutas públicas.
    }
};
