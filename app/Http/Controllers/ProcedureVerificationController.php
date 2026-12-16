<?php

namespace App\Http\Controllers;

use App\Enums\ProcedureRequestStatus;
use App\Models\ProcedureRequest;
use Inertia\Inertia;
use Inertia\Response;

/**
 * EN: Public verification page for signed procedure certificates (QR target).
 * ES: Página pública de verificación de constancias firmadas (destino del QR).
 */
class ProcedureVerificationController extends Controller
{
    public function show(string $code): Response
    {
        $procedure = ProcedureRequest::query()
            ->with(['student.studentProfile', 'career', 'campus', 'signer'])
            ->where('verification_code', $code)
            ->first();

        $valid = $procedure !== null
            && $procedure->signed_at !== null
            && $procedure->status === ProcedureRequestStatus::Aprobado->value;

        return Inertia::render('public/verify-procedure', [
            'valid' => $valid,
            'code' => $code,
            'procedure' => $valid ? [
                'tracking_code' => $procedure->tracking_code,
                'type_label' => $procedure->typeLabel(),
                'student_name' => $procedure->student?->name,
                'identity_document' => $procedure->student?->studentProfile?->identity_document,
                'career' => $procedure->career?->name,
                'campus' => $procedure->campus?->name,
                'signed_by' => $procedure->signer?->name,
                'signed_at' => $procedure->signed_at?->format('d/m/Y h:i A'),
                'issued_at' => $procedure->issued_at?->format('d/m/Y h:i A'),
                'document_hash_prefix' => $procedure->document_hash ? substr($procedure->document_hash, 0, 16) : null,
            ] : null,
        ]);
    }
}
