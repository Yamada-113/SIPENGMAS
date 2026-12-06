<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

class PdfSignature
{
    public static function isValid(UploadedFile $file): bool
    {
        $handle = fopen($file->getRealPath(), 'rb');
        if ($handle === false) {
            return false;
        }

        $header = fread($handle, 1024);
        fclose($handle);

        return $header !== false && strpos($header, '%PDF-') !== false;
    }
}
