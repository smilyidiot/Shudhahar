<?php

namespace App\Support;

/**
 * Embeds just DateTimeOriginal + GPS coordinates into a JPEG's EXIF data —
 * enough for PhotoExifData to read back, without pulling in a full
 * EXIF-writing library. Used to stamp real, downloaded demo photos with
 * genuine on-file metadata (rather than faking it only in the database)
 * and to build fixture images for tests. Any existing APPn segments are
 * stripped and replaced with a single fresh APP1/Exif segment.
 */
final class JpegExifWriter
{
    public static function embed(string $jpegBytes, \DateTimeInterface $takenAt, float $latitude, float $longitude): string
    {
        $tiff = self::buildTiff($takenAt, $latitude, $longitude);
        $app1Payload = "Exif\0\0".$tiff;
        $segment = "\xFF\xE1".pack('n', strlen($app1Payload) + 2).$app1Payload;

        $withoutAppSegments = self::stripAppSegments($jpegBytes);

        // $withoutAppSegments starts with the SOI marker (FFD8, 2 bytes);
        // the new segment goes immediately after it.
        return substr($withoutAppSegments, 0, 2).$segment.substr($withoutAppSegments, 2);
    }

    private static function stripAppSegments(string $jpeg): string
    {
        $out = substr($jpeg, 0, 2);
        $offset = 2;
        $length = strlen($jpeg);

        while ($offset < $length - 1) {
            if (ord($jpeg[$offset]) !== 0xFF) {
                break;
            }

            $marker = ord($jpeg[$offset + 1]);

            if ($marker === 0xDA) {
                // Start of Scan — the rest is compressed image data.
                $out .= substr($jpeg, $offset);
                break;
            }

            if ($marker === 0x01 || ($marker >= 0xD0 && $marker <= 0xD9)) {
                // Markers with no length/payload (TEM, RSTn).
                $offset += 2;

                continue;
            }

            $segmentLength = unpack('n', substr($jpeg, $offset + 2, 2))[1];
            $isAppSegment = $marker >= 0xE0 && $marker <= 0xEF;

            if (! $isAppSegment) {
                $out .= substr($jpeg, $offset, 2 + $segmentLength);
            }

            $offset += 2 + $segmentLength;
        }

        return $out;
    }

    private static function buildTiff(\DateTimeInterface $takenAt, float $latitude, float $longitude): string
    {
        $dateTimeString = $takenAt->format('Y:m:d H:i:s')."\0";

        $latRef = $latitude >= 0 ? "N\0" : "S\0";
        $lngRef = $longitude >= 0 ? "E\0" : "W\0";
        $latRational = self::toRational(abs($latitude));
        $lngRational = self::toRational(abs($longitude));

        $header = 'II'.pack('v', 42).pack('V', 8);

        $ifd0EntryCount = 3;
        $ifd0Offset = 8;
        $ifd0Size = 2 + $ifd0EntryCount * 12 + 4;
        $ifd0DateTimeOffset = $ifd0Offset + $ifd0Size;

        $exifIfdOffset = $ifd0DateTimeOffset + strlen($dateTimeString);
        $exifEntryCount = 1;
        $exifIfdSize = 2 + $exifEntryCount * 12 + 4;
        $exifDateTimeOffset = $exifIfdOffset + $exifIfdSize;

        $gpsIfdOffset = $exifDateTimeOffset + strlen($dateTimeString);
        $gpsEntryCount = 4;
        $gpsIfdSize = 2 + $gpsEntryCount * 12 + 4;
        $gpsLatOffset = $gpsIfdOffset + $gpsIfdSize;
        $gpsLngOffset = $gpsLatOffset + strlen($latRational);

        $ifd0 = pack('v', $ifd0EntryCount);
        $ifd0 .= self::entry(0x0132, 2, strlen($dateTimeString), $ifd0DateTimeOffset);
        $ifd0 .= self::entry(0x8769, 4, 1, $exifIfdOffset);
        $ifd0 .= self::entry(0x8825, 4, 1, $gpsIfdOffset);
        $ifd0 .= pack('V', 0);

        $exifIfd = pack('v', $exifEntryCount);
        $exifIfd .= self::entry(0x9003, 2, strlen($dateTimeString), $exifDateTimeOffset);
        $exifIfd .= pack('V', 0);

        $gpsIfd = pack('v', $gpsEntryCount);
        $gpsIfd .= self::entryInline(0x0001, 2, 2, $latRef);
        $gpsIfd .= self::entry(0x0002, 5, 3, $gpsLatOffset);
        $gpsIfd .= self::entryInline(0x0003, 2, 2, $lngRef);
        $gpsIfd .= self::entry(0x0004, 5, 3, $gpsLngOffset);
        $gpsIfd .= pack('V', 0);

        return $header
            .$ifd0
            .$dateTimeString
            .$exifIfd
            .$dateTimeString
            .$gpsIfd
            .$latRational
            .$lngRational;
    }

    private static function entry(int $tag, int $type, int $count, int $valueOrOffset): string
    {
        return pack('vvV', $tag, $type, $count).pack('V', $valueOrOffset);
    }

    private static function entryInline(int $tag, int $type, int $count, string $rawValue): string
    {
        return pack('vvV', $tag, $type, $count).str_pad($rawValue, 4, "\0");
    }

    /**
     * @return string three rationals (degrees, minutes, seconds), 8 bytes each
     */
    private static function toRational(float $decimalDegrees): string
    {
        $degrees = (int) $decimalDegrees;
        $minutesFloat = ($decimalDegrees - $degrees) * 60;
        $minutes = (int) $minutesFloat;
        $seconds = ($minutesFloat - $minutes) * 60;

        return pack('VV', $degrees, 1)
            .pack('VV', $minutes, 1)
            .pack('VV', (int) round($seconds * 10000), 10000);
    }
}
