<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\Admission;
use DateTimeInterface;

/**
 * Generates the official admission certificate PDF.
 * Genera el PDF oficial de la constancia de admisión.
 *
 * EN: Reproduces the institutional certificate (A4, single page) with the
 * official header, data sections, welcome letter, signature and document list.
 * ES: Reproduce la constancia institucional (A4, una sola página) con el
 * encabezado oficial, las secciones de datos, la carta de bienvenida, la firma
 * y la lista de documentos.
 */
final class AdmissionCertificatePdf
{
    private const PAGE_WIDTH = 595.28;

    private const PAGE_HEIGHT = 841.89;

    private const BLUE = '0.392 0.569 0.925';

    /**
     * Build the PDF bytes.
     * Construye los bytes del PDF.
     */
    public static function make(Admission $admission, ?DateTimeInterface $issuedAt = null): string
    {
        $issuedAt ??= now();

        $admission->loadMissing(['career', 'campus']);

        $campusName = $admission->campus?->full_name
            ?? $admission->campus?->name
            ?? 'Sede no asignada';

        $logo = self::logo();
        $content = '';

        if ($logo !== null) {
            $content .= "q 37.500 0 0 30.030 36.266 765.609 cm /I1 Do Q\n";
        }

        // Header | Encabezado
        $content .= self::text(112.633, 796.024, 10, true, 'República Bolivariana de Venezuela');
        $content .= self::text(112.633, 784.024, 10, true, 'Universidad Pedagógica Experimental Libertador');
        $content .= self::text(112.633, 772.120, 10, true, 'Secretaría - Coordinación Nacional de Admisión');
        $content .= self::text(370.676, 782.244, 10, true, 'Proceso Nacional de Admisión '.$admission->period_year);
        $content .= self::text(370.676, 769.860, 10, true, $issuedAt->format('d/m/Y h:i:s A'));

        // Title | Título
        $content .= self::text(221.800, 725.259, 12, true, 'Constancia de Admisión '.$admission->period_year);

        // Basic data | Datos básicos
        $content .= self::bar(35.516, 693.494, 524.249, 17.880);
        $content .= self::text(38.516, 698.870, 10, true, 'Datos Básicos');

        $nationality = match ($admission->nationality) {
            'V' => 'venezolano',
            'E' => 'extranjero',
            default => mb_strtolower((string) $admission->nationality),
        };

        $content .= self::text(38.516, 679.490, 10, true, 'Nacionalidad:');
        $content .= self::text(152.789, 679.490, 10, false, $nationality);
        $content .= self::text(309.901, 679.490, 10, true, 'Cédula:');
        $content .= self::text(411.132, 679.490, 10, false, (string) $admission->id_number);

        $content .= self::text(38.516, 660.110, 10, true, 'Modo Ingreso:');
        $content .= self::text(152.789, 660.110, 10, false, 'Nuevo Ingreso');
        $content .= self::text(309.901, 660.110, 10, true, 'Tipo Aspirante:');
        $content .= self::text(411.132, 660.110, 10, false, 'Bachiller');

        $campusLines = self::fitLines($campusName, 150.0, 10.0, 2);
        $content .= self::text(38.516, 634.790, 10, true, 'Sede Pedagógica:');
        if (count($campusLines) > 1) {
            $content .= self::text(152.789, 640.730, 10, false, $campusLines[0]);
            $content .= self::text(152.789, 628.850, 10, false, $campusLines[1]);
        } else {
            $content .= self::text(152.789, 634.790, 10, false, $campusLines[0] ?? '');
        }

        $careerName = $admission->career?->name ?? '—';
        $careerLines = self::fitLines($careerName, 380.0, 10.0, 1);
        $content .= self::text(38.516, 609.470, 10, true, 'Especialidad:');
        $content .= self::text(152.789, 609.470, 10, false, $careerLines[0] ?? '');

        // Personal data | Datos personales
        $content .= self::bar(35.516, 584.714, 524.249, 17.880);
        $content .= self::text(38.516, 590.090, 10, true, 'Datos Personales');

        $lastName = self::fitLines(mb_strtoupper((string) $admission->last_name), 150.0, 10.0, 1)[0] ?? '';
        $firstName = self::fitLines(mb_strtoupper((string) $admission->first_name), 140.0, 10.0, 1)[0] ?? '';
        $maritalStatus = self::fitLines($admission->maritalStatusLabel() ?? '—', 150.0, 10.0, 1)[0] ?? '';
        $sex = match ($admission->gender) {
            'masculino' => 'M',
            'femenino' => 'F',
            default => 'N/E',
        };

        $content .= self::text(38.516, 570.710, 10, true, 'Apellido(s):');
        $content .= self::text(152.789, 570.710, 10, false, $lastName);
        $content .= self::text(309.901, 570.710, 10, true, 'Nombre(s):');
        $content .= self::text(411.132, 570.710, 10, false, $firstName);

        $content .= self::text(38.516, 551.330, 10, true, 'Estado Civil:');
        $content .= self::text(152.789, 551.330, 10, false, $maritalStatus);
        $content .= self::text(309.901, 551.330, 10, true, 'Sexo:');
        $content .= self::text(411.132, 551.330, 10, false, $sex);

        // Welcome letter | Carta de bienvenida
        $content .= self::text(38.516, 503.100, 10, true, 'Estimado Aspirante:');

        $content .= self::text(38.516, 483.800, 10, false, '¡Felicitaciones! Usted ha sido ');
        $content .= self::text(160.200, 483.800, 10, true, 'admitido(a)');
        $content .= self::text(210.200, 483.800, 10, false, ' para iniciar sus estudios de pregrado conducentes al título de ');
        $content .= self::text(458.200, 483.800, 10, true, 'Profesor(a)');
        $content .= self::text(38.516, 471.800, 10, false, 'en la especialidad seleccionada.');

        $content .= self::text(
            38.516,
            447.900,
            10,
            false,
            'La Universidad Pedagógica Experimental Libertador (UPEL), dada a su sólida y larga trayectoria, le brindará experiencias',
        );
        $content .= self::text(
            38.516,
            436.000,
            10,
            false,
            'de aprendizaje novedosas y significativas que consolidarán su formación integral como profesional de la docencia para',
        );
        $content .= self::text(
            38.516,
            424.000,
            10,
            false,
            'contribuir con el desarrollo y transformación de nuestro país.',
        );

        $content .= self::text(38.516, 400.000, 10, false, '¡Bienvenido! a la Universidad de los Maestros.');

        // Signature | Firma
        [$signerName, $signerOffice] = self::signer($admission);
        $content .= self::text(257.000, 347.400, 10, true, 'Atentamente,');
        $content .= self::text(self::centeredX($signerName, 10), 311.600, 10, true, $signerName);
        $content .= self::text(self::centeredX($signerOffice, 10), 299.700, 10, true, $signerOffice);

        // Required documents | Documentos a consignar
        $content .= self::bar(35.516, 258.347, 524.249, 17.880);
        $content .= self::text(38.516, 263.700, 10, true, 'Documentos que debe consignar al momento de la inscripción');
        $content .= self::text(38.516, 227.700, 10, true, 'Bachilleres');

        $documents = [
            '- Constancia de Admisión On-line',
            '- Título de Bachiller o su equivalente. (Art. 1°, Resolución N° 004 del CNU de fecha 07-03-07 - Publicada en Gaceta Oficial',
            '38.645 el 15-03-07)',
            '- Original Notas Certificadas de Bachiller en formato vigente',
            '- Partida de Nacimiento Original',
            '- Fotocopia ampliada de la Cédula de Identidad',
            '- Una (1) fotografía tipo carnet, reciente y a color',
            '- Fotocopia del Registro Único del Sistema Nacional de Ingreso de Educación Universitaria. (requisito obligatorio)',
        ];

        $y = 191.600;
        foreach ($documents as $line) {
            $content .= self::text(38.516, $y, 10, false, $line);
            $y -= 11.950;
        }

        return self::build($content, $logo);
    }

    /**
     * Resolve who signed the admission and their role.
     * Resuelve quién realizó la admisión y su rol.
     *
     * The certificate is signed by the staff member who approved the
     * application (`reviewed_by`); older records fall back to the approval
     * history. Only when there is no trace does it use the issuing office.
     *
     * La constancia la firma quien aprobó la solicitud (`reviewed_by`); los
     * registros antiguos recurren al historial de aprobación. Solo cuando no
     * hay rastro se usa la oficina emisora.
     *
     * @return array{0: string, 1: string}
     */
    private static function signer(Admission $admission): array
    {
        $reviewer = $admission->reviewer;

        if ($reviewer === null) {
            $history = $admission->statusHistories()
                ->whereIn('to_status', ['aprobada', 'convertida'])
                ->whereNotNull('changed_by')
                ->latest('id')
                ->with('changedBy')
                ->first();

            $reviewer = $history?->changedBy;
        }

        if ($reviewer === null) {
            return ['Coordinación Nacional de Admisión', 'Secretaría'];
        }

        $role = $reviewer->getRoleNames()->first();
        $office = $role !== null
            ? (Role::tryFrom($role)?->label() ?? $role)
            : 'Coordinación Nacional de Admisión';

        return [$reviewer->name, $office];
    }

    /**
     * Horizontal position that centers a value on the page.
     * Posición horizontal que centra un valor en la página.
     */
    private static function centeredX(string $value, float $size): float
    {
        return max(38.516, (self::PAGE_WIDTH - self::width($value, $size)) / 2);
    }

    /**
     * Draw a blue section bar.
     * Dibuja una barra azul de sección.
     */
    private static function bar(float $x, float $y, float $width, float $height): string
    {
        return sprintf("%s rg\n%.3F %.3F %.3F %.3F re f\n0 0 0 rg\n", self::BLUE, $x, $y, $width, $height);
    }

    /**
     * Compose a text drawing operation.
     * Compone una operación de dibujo de texto.
     */
    private static function text(float $x, float $y, float $size, bool $bold, string $value): string
    {
        $font = $bold ? 'F2' : 'F1';
        $safe = self::escape($value);

        return sprintf(
            "BT /%s %.3F Tf 1 0 0 1 %.3F %.3F Tm (%s) Tj ET\n",
            $font,
            $size,
            $x,
            $y,
            $safe,
        );
    }

    /**
     * Wrap text to fit a maximum width.
     * Ajusta el texto a un ancho máximo.
     *
     * @return array<int, string>
     */
    private static function fitLines(string $value, float $maxWidth, float $size, int $maxLines): array
    {
        $words = preg_split('/\s+/u', trim($value)) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;

            if ($current === '' || self::width($candidate, $size) <= $maxWidth) {
                $current = $candidate;

                continue;
            }

            $lines[] = $current;
            $current = $word;
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        if ($lines === []) {
            $lines = [''];
        }

        if (count($lines) <= $maxLines) {
            return $lines;
        }

        $lines = array_slice($lines, 0, $maxLines);
        $last = array_key_last($lines);
        $lines[$last] = self::truncate($lines[$last], $maxWidth, $size);

        return $lines;
    }

    /**
     * Truncate a string with an ellipsis when it exceeds the width.
     * Recorta una cadena con puntos suspensivos cuando excede el ancho.
     */
    private static function truncate(string $value, float $maxWidth, float $size): string
    {
        if (self::width($value, $size) <= $maxWidth) {
            return $value;
        }

        while ($value !== '' && self::width($value.'…', $size) > $maxWidth) {
            $value = mb_substr($value, 0, -1);
        }

        return rtrim($value).'…';
    }

    /**
     * Approximate text width for Times-Roman at the given size.
     * Ancho aproximado del texto en Times-Roman para el tamaño indicado.
     */
    private static function width(string $value, float $size): float
    {
        return mb_strlen($value) * $size * 0.50;
    }

    /**
     * Escape a string for a PDF literal string.
     * Escapa una cadena para un literal PDF.
     */
    private static function escape(string $value): string
    {
        $value = str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $value);

        return @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value) ?: $value;
    }

    /**
     * Read the certificate logo as raw RGB + alpha data.
     * Lee el logo de la constancia como datos RGB + alfa.
     *
     * @return array{width: int, height: int, rgb: string, mask: string}|null
     */
    private static function logo(): ?array
    {
        $path = public_path('images/constancia-upel-logo.png');

        if (! is_file($path) || ! function_exists('imagecreatefrompng')) {
            return null;
        }

        $image = @imagecreatefrompng($path);

        if ($image === false) {
            return null;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $rgb = '';
        $mask = '';

        imagealphablending($image, false);
        imagesavealpha($image, true);

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $color = imagecolorat($image, $x, $y);
                $alpha = ($color >> 24) & 0x7F;

                $rgb .= chr(($color >> 16) & 0xFF);
                $rgb .= chr(($color >> 8) & 0xFF);
                $rgb .= chr($color & 0xFF);
                $mask .= chr((int) round((127 - $alpha) * 255 / 127));
            }
        }

        imagedestroy($image);

        return [
            'width' => $width,
            'height' => $height,
            'rgb' => gzcompress($rgb),
            'mask' => gzcompress($mask),
        ];
    }

    /**
     * Assemble the PDF document.
     * Ensambla el documento PDF.
     *
     * @param  array{width: int, height: int, rgb: string, mask: string}|null  $logo
     */
    private static function build(string $content, ?array $logo): string
    {
        $compressed = gzcompress($content);

        $resources = '<< /Font << /F1 5 0 R /F2 6 0 R >>';
        if ($logo !== null) {
            $resources .= ' /XObject << /I1 7 0 R >>';
        }
        $resources .= ' >>';

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::PAGE_WIDTH.' '.self::PAGE_HEIGHT.'] /Resources '.$resources.' /Contents 4 0 R >>',
            4 => '<< /Filter /FlateDecode /Length '.strlen($compressed).">>\nstream\n".$compressed."\nendstream",
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman /Encoding /WinAnsiEncoding >>',
            6 => '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Bold /Encoding /WinAnsiEncoding >>',
        ];

        if ($logo !== null) {
            $objects[7] = '<< /Type /XObject /Subtype /Image /Width '.$logo['width'].' /Height '.$logo['height']
                .' /ColorSpace /DeviceRGB /BitsPerComponent 8 /SMask 8 0 R /Filter /FlateDecode /Length '.strlen($logo['rgb'])
                .">>\nstream\n".$logo['rgb']."\nendstream";
            $objects[8] = '<< /Type /XObject /Subtype /Image /Width '.$logo['width'].' /Height '.$logo['height']
                .' /ColorSpace /DeviceGray /BitsPerComponent 8 /Filter /FlateDecode /Length '.strlen($logo['mask'])
                .">>\nstream\n".$logo['mask']."\nendstream";
        }

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $number => $object) {
            $offsets[$number] = strlen($pdf);
            $pdf .= $number." 0 obj\n".$object."\nendobj\n";
        }

        $xref = strlen($pdf);
        $size = count($objects) + 1;
        $pdf .= "xref\n0 ".$size."\n";
        $pdf .= "0000000000 65535 f \n";

        for ($number = 1; $number < $size; $number++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$number]);
        }

        $pdf .= "trailer\n<< /Size ".$size." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF";

        return $pdf;
    }
}
