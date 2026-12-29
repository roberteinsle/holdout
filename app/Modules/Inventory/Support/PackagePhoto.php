<?php

namespace App\Modules\Inventory\Support;

/**
 * Re-encodes a photo as a smaller JPEG. That also drops everything a phone hides
 * in the file, such as the place where it was taken.
 */
final class PackagePhoto
{
    /** The phone scales photos down before the upload; anything larger was not sent by the form. */
    private const MAX_PIXELS = 20_000_000;

    public static function jpeg(string $contents, int $maxEdge): ?string
    {
        $size = @getimagesizefromstring($contents);

        if ($size === false || $size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > self::MAX_PIXELS) {
            return null;
        }

        $source = @imagecreatefromstring($contents);

        if ($source === false) {
            return null;
        }

        $scale = min(1, $maxEdge / max($size[0], $size[1]));
        $width = max(1, (int) round($size[0] * $scale));
        $height = max(1, (int) round($size[1] * $scale));

        // White instead of black where a PNG or WebP is transparent.
        $target = imagecreatetruecolor($width, $height);
        imagefill($target, 0, 0, (int) imagecolorallocate($target, 255, 255, 255));
        imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, $size[0], $size[1]);

        ob_start();
        imagejpeg($target, null, 85);

        return ob_get_clean() ?: null;
    }
}
