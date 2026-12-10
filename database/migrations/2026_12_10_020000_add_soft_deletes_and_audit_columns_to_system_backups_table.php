<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('system_backups', static function (Blueprint $table): void {
            // EN: Soft-delete keeps the ZIP available for restore until the retention window ends.
            // ES: El soft-delete conserva el ZIP disponible para restaurar hasta que venza la retención.
            $table->softDeletes();

            // EN: Track who sent the backup to the trash.
            // ES: Registra quién envió el respaldo a la papelera.
            $table->foreignId('deleted_by')->nullable()->after('deleted_at')->constrained('users')->nullOnDelete();

            // EN: Exact timestamp when the automatic purge may delete the file permanently.
            // ES: Fecha exacta en la que la purga automática puede eliminar el archivo definitivamente.
            $table->timestamp('purge_after')->nullable()->after('deleted_by')->index();
        });
    }

    public function down(): void
    {
        Schema::table('system_backups', static function (Blueprint $table): void {
            $table->dropForeign(['deleted_by']);
            $table->dropColumn(['deleted_at', 'deleted_by', 'purge_after']);
        });
    }
};
