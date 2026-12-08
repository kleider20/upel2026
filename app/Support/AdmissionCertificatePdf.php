<?php

namespace App\Support;

use App\Models\Admission;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Generates the official admission certificate PDF.
 * Genera el PDF oficial de la constancia de admisión.
 *
 * EN: Uses DomPDF when available; falls back to a native PDF builder to avoid
 * adding dependencies.
 * ES: Usa DomPDF cuando está disponible; recurre a un generador PDF nativo para
 * no agregar dependencias.
 */
final class AdmissionCertificatePdf
{
    /**
     * Build the PDF bytes.
     * Construye los bytes del PDF.
     */
    public static function make(Admission $admission): string
    {
        $campusName = $admission->campus?->name
            ?? $admission->campus?->full_name
            ?? 'Sede no asignada';

        if (class_exists(Pdf::class)) {
            return Pdf::loadView('pdf.admission-certificate', [
                'admission' => $admission,
                'campusName' => $campusName,
            ])->output();
        }

        return self::simplePdf($admission, $campusName);
    }

    /**
     * Minimal native PDF fallback.
     * Respaldo PDF nativo mínimo.
     */
    private static function simplePdf(Admission $admission, string $campusName): string
    {
        $lines = [
            'República Bolivariana de Venezuela',
            'Universidad Pedagógica Experimental Libertador',
            'Secretaría - Coordinación Nacional de Admisión',
            '',
            'Constancia de Admisión '.$admission->period_year,
            '',
            'DATOS BÁSICOS',
            'Nacionalidad: '.($admission->nationalityLabel() ?? $admission->nationality),
            'Cédula: '.$admission->formattedIdNumber(),
            'Modo de Ingreso: Admisión en línea',
            'Tipo de Aspirante: Nuevo ingreso',
            'Sede Pedagógica: '.$campusName,
            'Especialidad: '.($admission->career?->name ?? '-'),
            '',
            'DATOS PERSONALES',
            'Apellidos: '.$admission->last_name,
            'Nombres: '.$admission->first_name,
            'Estado Civil: '.($admission->maritalStatusLabel() ?? '-'),
            'Sexo: '.($admission->genderLabel() ?? '-'),
            '',
            'La Universidad Pedagógica Experimental Libertador le da la bienvenida y hace',
            'constar que el(la) aspirante ha sido admitido(a) en el proceso de admisión,',
            'quedando sujeto(a) a la consignación de los recaudos exigidos para la inscripción.',
            '',
            'DOCUMENTOS A CONSIGNAR AL MOMENTO DE LA INSCRIPCIÓN',
            '1. Constancia de Admisión On-line',
            '2. Título de Bachiller',
            '3. Original Notas Certificadas de Bachiller',
            '4. Partida de Nacimiento Original',
            '5. Fotocopia ampliada de la Cédula de Identidad',
            '6. 1 fotografía tipo carnet',
            '7. Fotocopia del Registro Único del Sistema Nacional de Ingreso de Educación Universitaria',
            '',
            'Secretaría / Coordinación Nacional de Admisión',
            'Documento generado por el sistema UPEL.',
        ];

        $y = 760;
        $content = "BT\n/F1 10 Tf\n";
        foreach ($lines as $line) {
            $safe = self::escape($line);
            $content .= sprintf("1 0 0 1 50 %.2f Tm (%s) Tj\n", $y, $safe);
            $y -= 18;
            if ($y < 60) {
                break;
            }
        }
        $content .= "ET\n";

        $objects = [];
        $objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
        $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>';
        $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[] = '<< /Length '.strlen($content)." >>\nstream\n{$content}endstream";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $i => $obj) {
            $offsets[$i + 1] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n".$obj."\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";

        return $pdf;
    }

    /**
     * Escape text for PDF.
     * Escapa texto para PDF.
     */
    private static function escape(string $text): string
    {
        $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);

        return @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text) ?: $text;
    }
}
