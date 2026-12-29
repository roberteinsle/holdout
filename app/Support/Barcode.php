<?php

namespace App\Support;

/**
 * Barcodes are stored with 13 digits (EAN-13): UPC-A (12) and EAN-8 get leading
 * zeros, a GTIN-14 with a leading zero loses it. Spaces and dashes are ignored.
 */
final class Barcode
{
    public static function normalize(?string $input): ?string
    {
        $digits = preg_replace('/[\s-]/', '', (string) $input);

        if ($digits === '' || ! preg_match('/^\d{8,14}$/', $digits)) {
            return null;
        }

        if (strlen($digits) === 14) {
            if ($digits[0] !== '0') {
                return null;
            }

            $digits = substr($digits, 1);
        }

        return str_pad($digits, 13, '0', STR_PAD_LEFT);
    }

    /** Whether the last digit fits the others; catches digits misread from a photo. */
    public static function hasValidCheckDigit(string $barcode): bool
    {
        if (! preg_match('/^\d{13}$/', $barcode)) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $barcode[$i] * ($i % 2 === 0 ? 1 : 3);
        }

        return (10 - $sum % 10) % 10 === (int) $barcode[12];
    }

    /** The barcode as typed (digits only), for sources that know the short form. */
    public static function digits(?string $input): string
    {
        return (string) preg_replace('/\D/', '', (string) $input);
    }
}
