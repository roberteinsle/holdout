<?php

namespace App\Registries;

/**
 * What could be read from the photos of a package; null where nothing was
 * readable. Package unit is g, kg, ml or l, categoryKey a key from the
 * CategoryRegistry, barcode 13 digits, bestBefore a date as Y-m-d,
 * frontPhoto the position (from 0) of the photo that shows the front.
 */
final readonly class PhotoReading
{
    public function __construct(
        public ?string $name = null,
        public ?string $brand = null,
        public ?float $packageValue = null,
        public ?string $packageUnit = null,
        public ?string $categoryKey = null,
        public ?string $barcode = null,
        public ?string $bestBefore = null,
        public ?int $frontPhoto = null,
    ) {}
}
