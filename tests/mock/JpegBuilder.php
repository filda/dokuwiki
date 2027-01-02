<?php

namespace dokuwiki\test\mock;

/**
 * Builds small JPEG files with exactly the metadata a test needs
 */
class JpegBuilder
{
    public const SOF0 = 0xC0;
    public const APP0 = 0xE0;
    public const APP1 = 0xE1;
    public const APP13 = 0xED;
    public const COMMENT = 0xFE;

    /** The scan with the image data, it ends every file */
    public const SCAN = "\xFF\xDA\x00\x08\x01\x01\x00\x00\x3F\x00image data\xFF\xD9";

    /**
     * @param string ...$segments without the start of the image and the scan
     */
    public static function file(string ...$segments): string
    {
        return "\xFF\xD8" . implode('', $segments) . self::SCAN;
    }

    public static function segment(int $marker, string $data): string
    {
        return "\xFF" . pack('Cn', $marker, strlen($data) + 2) . $data;
    }

    public static function frame(int $width, int $height, int $channels = 3, int $marker = self::SOF0): string
    {
        return self::segment($marker, pack('CnnC', 8, $height, $width, $channels) . str_repeat("\1\x11\0", $channels));
    }

    public static function jfif(int $units, int $xDensity, int $yDensity, int $width = 0, int $height = 0): string
    {
        return self::segment(
            self::APP0,
            "JFIF\0" . pack('CCCnnCC', 1, 2, $units, $xDensity, $yDensity, $width, $height)
        );
    }

    /**
     * @param string $properties the content of rdf:Description
     */
    public static function xmp(string $properties): string
    {
        return self::segment(
            self::APP1,
            "http://ns.adobe.com/xap/1.0/\0" .
            '<x:xmpmeta xmlns:x="adobe:ns:meta/">' .
            '<rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#">' .
            '<rdf:Description rdf:about="" xmlns:dc="http://purl.org/dc/elements/1.1/">' . $properties .
            '</rdf:Description></rdf:RDF></x:xmpmeta>'
        );
    }

    /**
     * @param string ...$resources made by resource()
     */
    public static function photoshop(string ...$resources): string
    {
        return self::segment(self::APP13, "Photoshop 3.0\0" . implode('', $resources));
    }

    public static function resource(int $type, string $data, string $name = ''): string
    {
        $name = chr(strlen($name)) . $name;
        return '8BIM' . pack('n', $type) . self::pad($name) . pack('N', strlen($data)) . self::pad($data);
    }

    /**
     * @param array{int, string} ...$datasets number and value
     */
    public static function iptc(array ...$datasets): string
    {
        $data = '';
        foreach ($datasets as [$number, $value]) {
            $data .= "\x1C\x02" . pack('Cn', $number, strlen($value)) . $value;
        }
        return self::resource(0x0404, $data, 'Caption');
    }

    private static function pad(string $data): string
    {
        return strlen($data) % 2 === 0 ? $data : $data . "\0";
    }
}
