<?php

namespace App\Console\Commands;

use App\Models\NewsPost;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('news:prune')]
#[Description('Elimina las noticias que ya cumplieron un año desde su publicación.')]
class PruneOldNews extends Command
{
    /**
     * Deletes news items older than one year.
     * Elimina las noticias con más de un año de antigüedad.
     */
    public function handle(): int
    {
        $cutoff = now()->subYear()->toDateString();

        $deleted = NewsPost::query()
            ->whereDate('date', '<', $cutoff)
            ->delete();

        $this->info("Noticias eliminadas: {$deleted}.");

        return self::SUCCESS;
    }
}
