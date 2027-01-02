<?php

namespace dokuwiki\test\mock;

use InvalidArgumentException;

/**
 * Builds EXIF segments in the layout JpegMeta writes: the directory first, then its values in the order of the entries
 *
 * An entry is [tag, type, values]. Values are a string for texts, [numerator, denominator] pairs for rationals,
 * the entries of the directory for DIRECTORY and the data for BLOB.
 *
 * @phpstan-type Entry array{int, int, mixed}
 */
class ExifBuilder
{
    public const BYTE = 1;
    public const ASCII = 2;
    public const SHORT = 3;
    public const LONG = 4;
    public const RATIONAL = 5;
    public const SBYTE = 6;
    public const UNDEFINED = 7;
    public const SSHORT = 8;
    public const SLONG = 9;
    public const SRATIONAL = 10;
    public const FLOAT = 11;
    public const DOUBLE = 12;

    /** Offset of another directory */
    public const DIRECTORY = -1;
    /** Offset of data behind all other values, such as a thumbnail */
    public const BLOB = -2;

    public function __construct(private readonly bool $bigEndian = false)
    {
    }

    /**
     * @param list<Entry> $ifd0
     * @param list<Entry> $ifd1
     */
    public function segment(array $ifd0, array $ifd1 = []): string
    {
        return JpegBuilder::segment(JpegBuilder::APP1, $this->data($ifd0, $ifd1));
    }

    /**
     * @param list<Entry> $ifd0
     * @param list<Entry> $ifd1
     */
    public function data(array $ifd0, array $ifd1 = []): string
    {
        $tiff = ($this->bigEndian ? 'MM' : 'II') . $this->short(42) . $this->long(8);
        $tiff .= $this->directory($ifd0, 8, true);
        return "Exif\0\0" . $tiff . $this->directory($ifd1, strlen($tiff), false);
    }

    /**
     * @param list<Entry> $entries
     */
    private function directory(array $entries, int $offset, bool $hasNext): string
    {
        $head = $this->short(count($entries));
        $dataOffset = $offset + 2 + count($entries) * 12 + 4;
        $data = '';
        $blob = '';
        $blobPosition = 0;
        foreach ($entries as [$tag, $type, $values]) {
            $head .= $this->short($tag);
            if ($type === self::DIRECTORY) {
                /** @var list<Entry> $values */
                $head .= $this->short(self::LONG) . $this->long(1) . $this->long($dataOffset + strlen($data));
                $data .= $this->directory($values, $dataOffset + strlen($data), false);
                continue;
            }
            if ($type === self::BLOB) {
                $head .= $this->short(self::LONG) . $this->long(1);
                $blobPosition = strlen($head);
                $head .= $this->long(0);
                /** @var string $values */
                $blob = $values;
                continue;
            }
            /** @var string|list<mixed> $values */
            $head .= $this->short($type) . $this->long(is_string($values) ? strlen($values) : count($values));
            $value = is_string($values) ? $values : $this->numbers($type, $values);
            if (strlen($value) <= 4) {
                $head .= str_pad($value, 4, "\0");
            } else {
                $head .= $this->long($dataOffset + strlen($data));
                $data .= $value;
            }
        }
        if ($blob !== '') {
            $head = substr_replace($head, $this->long($dataOffset + strlen($data)), $blobPosition, 4);
            $data .= $blob;
        }
        return $head . $this->long($hasNext ? $dataOffset + strlen($data) : 0) . $data;
    }

    /**
     * @param list<mixed> $values
     */
    private function numbers(int $type, array $values): string
    {
        if ($type === self::RATIONAL || $type === self::SRATIONAL) {
            /** @var list<array{int, int}> $values */
            return implode('', array_map(fn($value) => $this->long($value[0]) . $this->long($value[1]), $values));
        }

        /** @var list<int|float> $values */
        return implode('', array_map(fn($value) => match ($type) {
            self::BYTE, self::SBYTE => chr((int)$value & 0xFF),
            self::SHORT, self::SSHORT => $this->short((int)$value),
            self::LONG, self::SLONG => $this->long((int)$value),
            self::FLOAT => pack($this->bigEndian ? 'G' : 'g', $value),
            self::DOUBLE => pack($this->bigEndian ? 'E' : 'e', $value),
            default => throw new InvalidArgumentException("Type $type holds no numbers"),
        }, $values));
    }

    private function short(int $value): string
    {
        return pack($this->bigEndian ? 'n' : 'v', $value);
    }

    private function long(int $value): string
    {
        return pack($this->bigEndian ? 'N' : 'V', $value);
    }
}
