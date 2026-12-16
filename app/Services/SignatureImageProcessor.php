<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * EN: Normalizes signature/seal images (resize + white background to transparent PNG).
 * ES: Normaliza imágenes de firma/sello (redimensiona + fondo blanco a PNG transparente).
 */
class SignatureImageProcessor
{
    /**
     * EN: Process an uploaded image and store it as a transparent PNG.
     * ES: Procesa una imagen subida y la guarda como PNG transparente.
     *
     * @return string Stored path on the given disk.
     */
    public function process(UploadedFile $file, string $directory, string $disk = 'public', int $maxWidth = 400): string
    {
        $contents = file_get_contents($file->getRealPath());
        if ($contents === false) {
            throw new RuntimeException('No se pudo leer la imagen subida.');
        }

        $source = @imagecreatefromstring($contents);
        if ($source === false) {
            throw new RuntimeException('La imagen de firma/sello no es válida.');
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $targetWidth = min($maxWidth, max(1, $width));
        $targetHeight = (int) max(1, round($height * ($targetWidth / max(1, $width))));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefill($canvas, 0, 0, $transparent);

        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        // EN: Convert near-white/light pixels to transparent so signatures/seals
        // do not paint white boxes over the PDF text.
        // ES: Convierte píxeles casi blancos/claros a transparente para que firmas/sellos
        // no dejen recuadros blancos sobre el texto del PDF.
        for ($y = 0; $y < $targetHeight; $y++) {
            for ($x = 0; $x < $targetWidth; $x++) {
                $rgba = imagecolorat($canvas, $x, $y);
                $alpha = ($rgba & 0x7F000000) >> 24;
                $red = ($rgba >> 16) & 0xFF;
                $green = ($rgba >> 8) & 0xFF;
                $blue = $rgba & 0xFF;

                $isNearWhite = $red >= 245 && $green >= 245 && $blue >= 245;
                $isVeryLight = $red >= 235 && $green >= 235 && $blue >= 235 && (($red + $green + $blue) / 3) >= 242;

                if ($isNearWhite || $isVeryLight) {
                    imagesetpixel($canvas, $x, $y, $transparent);

                    continue;
                }

                // EN: Keep semi-transparent anti-aliased edges.
                // ES: Conserva bordes suavizados semitransparentes.
                if ($alpha > 0) {
                    imagesetpixel($canvas, $x, $y, imagecolorallocatealpha($canvas, $red, $green, $blue, $alpha));
                }
            }
        }

        ob_start();
        imagepng($canvas);
        $png = (string) ob_get_clean();

        imagedestroy($source);
        imagedestroy($canvas);

        $name = uniqid('img_', true).'.png';
        $path = trim($directory, '/').'/'.$name;
        Storage::disk($disk)->put($path, $png);

        return $path;
    }
}
