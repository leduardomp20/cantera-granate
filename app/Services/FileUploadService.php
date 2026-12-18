<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Helpers;
use RuntimeException;

class FileUploadService
{
    private const ALLOWED_MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'application/pdf' => 'pdf',
    ];

    public static function storeProof(array $file): array
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            throw new RuntimeException('Carga de comprobante inválida.');
        }

        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                throw new RuntimeException('El archivo excede el tamaño máximo permitido (5 MB).');
            case UPLOAD_ERR_NO_FILE:
                throw new RuntimeException('Debe adjuntar el comprobante de pago (JPG, PNG o PDF).');
            default:
                throw new RuntimeException('Error al subir el comprobante. Intente nuevamente.');
        }

        $maxBytes = (int) Helpers::config('security.max_upload_bytes', 5242880);
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            throw new RuntimeException('El comprobante debe pesar entre 1 byte y 5 MB.');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new RuntimeException('Archivo temporal inválido.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($tmpPath);

        if (!array_key_exists($detectedMime, self::ALLOWED_MIME_EXTENSIONS)) {
            throw new RuntimeException('Formato no permitido. Solo se aceptan imágenes JPG, PNG o documentos PDF.');
        }

        if (!self::verifyMagicBytes($tmpPath, $detectedMime)) {
            throw new RuntimeException('La firma binaria del archivo no coincide con un JPG, PNG o PDF válido.');
        }

        $ext = self::ALLOWED_MIME_EXTENSIONS[$detectedMime];
        $uploadDir = rtrim((string) Helpers::config('paths.uploads_comprobantes', dirname(__DIR__, 2) . '/uploads/comprobantes'), '/\\');
        if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0750, true)) {
            throw new RuntimeException('No se pudo preparar el directorio seguro de comprobantes.');
        }

        $hashedName = bin2hex(random_bytes(20)) . '_' . date('YmdHis') . '.' . $ext;
        $destination = $uploadDir . DIRECTORY_SEPARATOR . $hashedName;

        if (!move_uploaded_file($tmpPath, $destination)) {
            throw new RuntimeException('No se pudo almacenar el comprobante en el servidor.');
        }

        @chmod($destination, 0640);

        return [
            'filename' => $hashedName,
            'mime' => $detectedMime,
            'size' => $size,
        ];
    }

    private static function verifyMagicBytes(string $path, string $mime): bool
    {
        $handle = @fopen($path, 'rb');
        if (!$handle) {
            return false;
        }
        $bytes = fread($handle, 12);
        fclose($handle);

        if ($bytes === false || strlen($bytes) < 4) {
            return false;
        }

        return match ($mime) {
            'image/jpeg' => str_starts_with($bytes, "\xFF\xD8\xFF"),
            'image/png' => str_starts_with($bytes, "\x89PNG\r\n\x1A\n"),
            'application/pdf' => str_starts_with(ltrim($bytes), '%PDF-'),
            default => false,
        };
    }

    public static function streamProof(string $filename, ?string $expectedMime = null): void
    {
        $safeName = basename($filename);
        if ($safeName === '' || !preg_match('/^[a-f0-9]+_\d{14}\.(jpg|png|pdf)$/', $safeName)) {
            http_response_code(404);
            exit('Comprobante no encontrado.');
        }

        $uploadDir = rtrim((string) Helpers::config('paths.uploads_comprobantes', dirname(__DIR__, 2) . '/uploads/comprobantes'), '/\\');
        $fullPath = $uploadDir . DIRECTORY_SEPARATOR . $safeName;
        if (!is_file($fullPath)) {
            http_response_code(404);
            exit('Archivo de comprobante no localizado.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) ($expectedMime ?: $finfo->file($fullPath));
        if (!array_key_exists($mime, self::ALLOWED_MIME_EXTENSIONS)) {
            $mime = 'application/octet-stream';
        }

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($fullPath));
        header('Content-Disposition: inline; filename="' . $safeName . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=300');
        readfile($fullPath);
        exit;
    }
}
