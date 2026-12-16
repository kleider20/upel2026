<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * EN: Adds payment verification, dean signature/seal and verification fields for procedure certificates.
     * ES: Agrega campos de verificación de pago, firma/sello del decano y verificación para constancias.
     */
    public function up(): void
    {
        Schema::table('procedure_requests', function (Blueprint $table): void {
            $table->string('payment_receipt_path')->nullable()->after('student_attachment_path');
            $table->foreignId('payment_verified_by')->nullable()->after('payment_receipt_path')->constrained('users')->nullOnDelete();
            $table->timestamp('payment_verified_at')->nullable()->after('payment_verified_by');
            $table->foreignId('signed_by')->nullable()->after('reviewed_at')->constrained('users')->nullOnDelete();
            $table->timestamp('signed_at')->nullable()->after('signed_by');
            $table->string('verification_code')->nullable()->unique()->after('signed_at');
            $table->string('document_hash', 64)->nullable()->after('verification_code');
            $table->timestamp('issued_at')->nullable()->after('document_hash');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('signature_image_path')->nullable()->after('remember_token');
        });

        Schema::table('campuses', function (Blueprint $table): void {
            $table->string('seal_image_path')->nullable()->after('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('procedure_requests', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('payment_verified_by');
            $table->dropConstrainedForeignId('signed_by');
            $table->dropColumn([
                'payment_receipt_path',
                'payment_verified_at',
                'signed_at',
                'verification_code',
                'document_hash',
                'issued_at',
            ]);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('signature_image_path');
        });

        Schema::table('campuses', function (Blueprint $table): void {
            $table->dropColumn('seal_image_path');
        });
    }
};
