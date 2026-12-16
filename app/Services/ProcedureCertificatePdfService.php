<?php

namespace App\Services;

use App\Models\ProcedureRequest;
use App\Models\User;
use App\Support\ProcedureRecordStorage;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * EN: Generates the official signed/sealed procedure certificate PDF with QR verification.
 * ES: Genera el PDF oficial de constancia firmada/sellada con QR de verificación.
 */
class ProcedureCertificatePdfService
{
    public function __construct(
        private readonly OperationalDocumentStorage $documents,
    ) {}

    /**
     * EN: Render, store and return certificate metadata.
     * ES: Renderiza, almacena y devuelve metadatos de la constancia.
     *
     * @return array{path:string,hash:string,verification_code:string,issued_at:Carbon}
     */
    public function generate(ProcedureRequest $procedure, User $signer): array
    {
        $procedure->loadMissing(['student.studentProfile', 'student.admission', 'career', 'campus', 'signer']);
        $student = $procedure->student;
        $campus = $procedure->campus ?? $student?->studentProfile?->campus;

        $verificationCode = $procedure->verification_code ?: ProcedureRequest::nextVerificationCode();
        $verifyUrl = route('procedures.verify', ['code' => $verificationCode], absolute: true);
        $issuedAt = now();

        $signature = $this->imageDataUri($signer->signature_image_path);
        $seal = $this->imageDataUri($campus?->seal_image_path);
        $upelLogo = $this->publicImageDataUri(public_path('images/logos/upel-logo.png'));
        $impmLogo = $this->publicImageDataUri(public_path('images/logos/impm-logo.png'));
        $qrDataUri = $this->qrDataUri($verifyUrl);

        $html = view('pdf.procedure-certificate', [
            'procedure' => $procedure,
            'student' => $student,
            'profile' => $student?->studentProfile,
            'admission' => $student?->admission,
            'career' => $procedure->career ?? $student?->studentProfile?->career,
            'campus' => $campus,
            'signer' => $signer,
            'verificationCode' => $verificationCode,
            'verifyUrl' => $verifyUrl,
            'issuedAt' => $issuedAt,
            'signatureDataUri' => $signature,
            'sealDataUri' => $seal,
            'upelLogoDataUri' => $upelLogo,
            'impmLogoDataUri' => $impmLogo,
            'qrDataUri' => $qrDataUri,
        ])->render();

        $pdf = app('dompdf.wrapper');
        $pdf->loadHTML($html)->setPaper('letter');

        $bytes = $pdf->output();
        $hash = hash('sha256', $bytes);

        $fileName = ProcedureRecordStorage::fileName($student, 'constancia-'.$procedure->tracking_code, 'pdf');
        $path = ProcedureRecordStorage::constanciasDirectory($student).'/'.$fileName;
        $this->documents->put($path, $bytes);

        return [
            'path' => $path,
            'hash' => $hash,
            'verification_code' => $verificationCode,
            'issued_at' => $issuedAt,
        ];
    }

    /**
     * EN: Build a data URI for a stored public-disk image.
     * ES: Construye un data URI para una imagen almacenada en disco público.
     */
    private function imageDataUri(?string $path): ?string
    {
        if (! is_string($path) || $path === '') {
            return null;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            return null;
        }

        $bytes = $disk->get($path);
        $mime = str_ends_with(strtolower($path), '.png') ? 'image/png' : 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }

    /**
     * EN: Build a data URI for a local public file.
     * ES: Construye un data URI para un archivo público local.
     */
    private function publicImageDataUri(string $path): ?string
    {
        if (! is_file($path)) {
            return null;
        }

        $bytes = file_get_contents($path);
        if ($bytes === false) {
            return null;
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = $ext === 'png' ? 'image/png' : 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }

    /**
     * EN: Generate a local QR as SVG data URI (BaconQrCode when available).
     * ES: Genera un QR local como data URI SVG (BaconQrCode cuando está disponible).
     */
    private function qrDataUri(string $url): ?string
    {
        if (! class_exists(Writer::class)) {
            return null;
        }

        try {
            $renderer = new ImageRenderer(
                new RendererStyle(120, 0),
                new SvgImageBackEnd,
            );
            $writer = new Writer($renderer);
            $svg = $writer->writeString($url);

            return 'data:image/svg+xml;base64,'.base64_encode($svg);
        } catch (\Throwable) {
            return null;
        }
    }
}
