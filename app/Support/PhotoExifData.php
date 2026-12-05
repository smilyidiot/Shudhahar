<?php

namespace App\Support;

/**
 * Reads just the two EXIF facts the hygiene-photo feature cares about —
 * when and where the photo was actually taken — straight off the file,
 * rather than trusting whatever the uploader claims. Returns nulls for
 * anything missing or unparsable rather than throwing, since "missing"
 * is an expected, handled case here (see PhotoHasGpsAndTimestamp).
 */
final class PhotoExifData
{
    public function __construct(
        public readonly ?\DateTimeImmutable $takenAt,
        public readonly ?float $latitude,
        public readonly ?float $longitude,
    ) {}

    public function hasGpsAndTimestamp(): bool
    {
        return $this->takenAt !== null && $this->latitude !== null && $this->longitude !== null;
    }

    public static function fromFile(string $path): self
    {
        $exif = @exif_read_data($path, 'EXIF,GPS', true);

        if ($exif === false) {
            return new self(null, null, null);
        }

        $takenAt = self::parseDateTime(
            $exif['EXIF']['DateTimeOriginal'] ?? $exif['IFD0']['DateTime'] ?? null
        );

        $gps = $exif['GPS'] ?? null;
        $latitude = null;
        $longitude = null;

        if ($gps && isset($gps['GPSLatitude'], $gps['GPSLatitudeRef'], $gps['GPSLongitude'], $gps['GPSLongitudeRef'])) {
            $latitude = self::toDecimal((array) $gps['GPSLatitude'], (string) $gps['GPSLatitudeRef']);
            $longitude = self::toDecimal((array) $gps['GPSLongitude'], (string) $gps['GPSLongitudeRef']);
        }

        return new self($takenAt, $latitude, $longitude);
    }

    private static function parseDateTime(?string $raw): ?\DateTimeImmutable
    {
        if (! $raw) {
            return null;
        }

        $parsed = \DateTimeImmutable::createFromFormat('Y:m:d H:i:s', $raw);

        return $parsed ?: null;
    }

    /**
     * @param  array<int, string>  $dms  [degrees, minutes, seconds] as EXIF rationals ("41/1")
     */
    private static function toDecimal(array $dms, string $hemisphere): ?float
    {
        if (count($dms) < 3) {
            return null;
        }

        $degrees = self::rationalToFloat((string) $dms[0]);
        $minutes = self::rationalToFloat((string) $dms[1]);
        $seconds = self::rationalToFloat((string) $dms[2]);

        $decimal = $degrees + ($minutes / 60) + ($seconds / 3600);

        return str_starts_with(strtoupper($hemisphere), 'S') || str_starts_with(strtoupper($hemisphere), 'W')
            ? -$decimal
            : $decimal;
    }

    private static function rationalToFloat(string $rational): float
    {
        [$numerator, $denominator] = array_pad(explode('/', $rational), 2, '1');
        $denominator = (float) $denominator;

        return $denominator !== 0.0 ? ((float) $numerator) / $denominator : 0.0;
    }
}
