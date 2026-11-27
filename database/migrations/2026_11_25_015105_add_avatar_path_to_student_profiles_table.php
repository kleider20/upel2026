<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Avatar del perfil estudiantil, independiente de la foto del expediente.
     */
    public function up(): void
    {
        Schema::table('student_profiles', static function (Blueprint $table): void {
            $table->string('avatar_path')->nullable()->after('emergency_contact');
        });
    }

    public function down(): void
    {
        Schema::table('student_profiles', static function (Blueprint $table): void {
            $table->dropColumn('avatar_path');
        });
    }
};
