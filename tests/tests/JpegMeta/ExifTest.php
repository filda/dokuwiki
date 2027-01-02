<?php

namespace dokuwiki\test\JpegMeta;

use dokuwiki\test\mock\ExifBuilder;
use dokuwiki\test\mock\JpegBuilder;
use JpegMeta;
use PHPUnit\Framework\Attributes\DataProvider;

class ExifTest extends JpegMetaTestCase
{
    private const IFD0 = [
        'ImageDescription' => [0x010E, ExifBuilder::ASCII, "A lake\0"],
        'Make' => [0x010F, ExifBuilder::ASCII, "Maker\0"],
        'Model' => [0x0110, ExifBuilder::ASCII, "M1\0"],
        'Orientation' => [0x0112, ExifBuilder::SHORT, [6]],
        'XResolution' => [0x011A, ExifBuilder::RATIONAL, [[72, 1]]],
        'YResolution' => [0x011B, ExifBuilder::RATIONAL, [[145, 2]]],
        'ResolutionUnit' => [0x0128, ExifBuilder::SHORT, [2]],
        'Software' => [0x0131, ExifBuilder::ASCII, "Editor\0"],
        'DateTime' => [0x0132, ExifBuilder::ASCII, "2001:02:03 04:05:06\0"],
        'Artist' => [0x013B, ExifBuilder::ASCII, "Somebody\0"],
        'WhitePoint' => [0x013E, ExifBuilder::RATIONAL, [[313, 1000], [329, 1000]]],
        'PrimaryChromaticities' => [0x013F, ExifBuilder::RATIONAL, [[1, 2], [3, 2], [5, 2], [7, 2], [9, 2], [11, 2]]],
        'YCbCrCoefficients' => [0x0211, ExifBuilder::RATIONAL, [[299, 1000], [587, 1000], [114, 1000]]],
        'YCbCrSubSampling' => [0x0212, ExifBuilder::SHORT, [2, 1]],
        'YCbCrPositioning' => [0x0213, ExifBuilder::SHORT, [1]],
        'ReferenceBlackWhite' => [0x0214, ExifBuilder::RATIONAL, [[0, 1], [255, 1], [0, 1], [128, 1], [0, 1], [64, 1]]],
        'Copyright' => [0x8298, ExifBuilder::ASCII, "CC0\0"],
    ];

    private const EXIF = [
        'ExposureTime' => [0x829A, ExifBuilder::RATIONAL, [[1, 250]]],
        'FNumber' => [0x829D, ExifBuilder::RATIONAL, [[28, 10]]],
        'ExposureProgram' => [0x8822, ExifBuilder::SHORT, [2]],
        'SpectralSensitivity' => [0x8824, ExifBuilder::ASCII, "none\0"],
        'ISOSpeedRatings' => [0x8827, ExifBuilder::SHORT, [100, 200, 300]],
        'OECF' => [0x8828, ExifBuilder::UNDEFINED, 'oecf1'],
        'EXIFVersion' => [0x9000, ExifBuilder::UNDEFINED, '0230'],
        'DateTimeOriginal' => [0x9003, ExifBuilder::ASCII, "2001:02:03 04:05:07\0"],
        'DateTimeDigitized' => [0x9004, ExifBuilder::ASCII, "2001:02:03 04:05:08\0"],
        'ComponentsConfiguration' => [0x9101, ExifBuilder::UNDEFINED, "\1\2\3\0"],
        'CompressedBitsPerPixel' => [0x9102, ExifBuilder::RATIONAL, [[4, 1]]],
        'ShutterSpeedValue' => [0x9201, ExifBuilder::SRATIONAL, [[8, 1]]],
        'ApertureValue' => [0x9202, ExifBuilder::RATIONAL, [[3, 1]]],
        'BrightnessValue' => [0x9203, ExifBuilder::SRATIONAL, [[5, 2]]],
        'ExposureBiasValue' => [0x9204, ExifBuilder::SRATIONAL, [[1, 3]]],
        'MaxApertureValue' => [0x9205, ExifBuilder::RATIONAL, [[14, 10]]],
        'SubjectDistance' => [0x9206, ExifBuilder::RATIONAL, [[7, 2]]],
        'MeteringMode' => [0x9207, ExifBuilder::SHORT, [5]],
        'LightSource' => [0x9208, ExifBuilder::SHORT, [4]],
        'Flash' => [0x9209, ExifBuilder::SHORT, [16]],
        'FocalLength' => [0x920A, ExifBuilder::RATIONAL, [[50, 1]]],
        'MakerNote' => [0x927C, ExifBuilder::UNDEFINED, 'secret note'],
        'UserComment' => [0x9286, ExifBuilder::UNDEFINED, 'A comment'],
        'SubSecTime' => [0x9290, ExifBuilder::ASCII, "01\0"],
        'SubSecTimeOriginal' => [0x9291, ExifBuilder::ASCII, "02\0"],
        'SubSecTimeDigitized' => [0x9292, ExifBuilder::ASCII, "03\0"],
        'FlashPixVersion' => [0xA000, ExifBuilder::UNDEFINED, '0100'],
        'ColorSpace' => [0xA001, ExifBuilder::SHORT, [1]],
        'PixelXDimension' => [0xA002, ExifBuilder::LONG, [0x89ABCDEF]],
        'PixelYDimension' => [0xA003, ExifBuilder::LONG, [70000]],
        'RelatedSoundFile' => [0xA004, ExifBuilder::ASCII, "DSC00001.WAV\0"],
        'FlashEnergy' => [0xA20B, ExifBuilder::RATIONAL, [[9, 1]]],
        'SpatialFrequencyResponse' => [0xA20C, ExifBuilder::UNDEFINED, 'response'],
        'FocalPlaneXResolution' => [0xA20E, ExifBuilder::RATIONAL, [[10, 1]]],
        'FocalPlaneYResolution' => [0xA20F, ExifBuilder::RATIONAL, [[11, 1]]],
        'FocalPlaneResolutionUnit' => [0xA210, ExifBuilder::SHORT, [3]],
        'SubjectLocation' => [0xA214, ExifBuilder::SHORT, [320, 240]],
        'ExposureIndex' => [0xA215, ExifBuilder::RATIONAL, [[12, 1]]],
        'SensingMethod' => [0xA217, ExifBuilder::SHORT, [2]],
        'FileSource' => [0xA300, ExifBuilder::UNDEFINED, "\3"],
        'SceneType' => [0xA301, ExifBuilder::UNDEFINED, "\1"],
        'CFAPattern' => [0xA302, ExifBuilder::UNDEFINED, "\0\2\0\2\0\1"],
    ];

    private const INTEROP = [
        'InteroperabilityIndex' => [0x0001, ExifBuilder::ASCII, "R98\0"],
        'InteroperabilityVersion' => [0x0002, ExifBuilder::UNDEFINED, '0100'],
        'RelatedImageFileFormat' => [0x1000, ExifBuilder::ASCII, "JPEG\0"],
        'RelatedImageWidth' => [0x1001, ExifBuilder::LONG, [4001]],
        'RelatedImageLength' => [0x1002, ExifBuilder::LONG, [3001]],
    ];

    private const GPS = [
        'GPSVersionID' => [0x0000, ExifBuilder::BYTE, [2, 3, 0, 1]],
        'GPSLatitudeRef' => [0x0001, ExifBuilder::ASCII, "N\0"],
        'GPSLatitude' => [0x0002, ExifBuilder::RATIONAL, [[49, 1], [11, 1], [305, 10]]],
        'GPSLongitudeRef' => [0x0003, ExifBuilder::ASCII, "E\0"],
        'GPSLongitude' => [0x0004, ExifBuilder::RATIONAL, [[16, 1], [36, 1], [0, 1]]],
        'GPSAltitudeRef' => [0x0005, ExifBuilder::ASCII, "0\0"],
        'GPSAltitude' => [0x0006, ExifBuilder::RATIONAL, [[1603, 1]]],
        'GPSTimeStamp' => [0x0007, ExifBuilder::RATIONAL, [[12, 1], [30, 1], [59, 1]]],
        'GPSSatellites' => [0x0008, ExifBuilder::ASCII, "1, 2, 3\0"],
        'GPSStatus' => [0x0009, ExifBuilder::ASCII, "A\0"],
        'GPSMeasureMode' => [0x000A, ExifBuilder::ASCII, "3\0"],
        'GPSDOP' => [0x000B, ExifBuilder::RATIONAL, [[13, 1]]],
        'GPSSpeedRef' => [0x000C, ExifBuilder::ASCII, "K\0"],
        'GPSSpeed' => [0x000D, ExifBuilder::RATIONAL, [[14, 1]]],
        'GPSTrackRef' => [0x000E, ExifBuilder::ASCII, "T\0"],
        'GPSTrack' => [0x000F, ExifBuilder::RATIONAL, [[15, 1]]],
        'GPSImgDirectionRef' => [0x0010, ExifBuilder::ASCII, "M\0"],
        'GPSImgDirection' => [0x0011, ExifBuilder::RATIONAL, [[16, 1]]],
        'GPSMapDatum' => [0x0012, ExifBuilder::ASCII, "WGS-84\0"],
        'GPSDestLatitudeRef' => [0x0013, ExifBuilder::ASCII, "S\0"],
        'GPSDestLatitude' => [0x0014, ExifBuilder::RATIONAL, [[50, 1], [5, 1], [1, 1]]],
        'GPSDestLongitudeRef' => [0x0015, ExifBuilder::ASCII, "W\0"],
        'GPSDestLongitude' => [0x0016, ExifBuilder::RATIONAL, [[14, 1], [25, 1], [2, 1]]],
        'GPSDestBearingRef' => [0x0017, ExifBuilder::ASCII, "T\0"],
        'GPSDestBearing' => [0x0018, ExifBuilder::RATIONAL, [[17, 1]]],
        'GPSDestDistanceRef' => [0x0019, ExifBuilder::ASCII, "N\0"],
        'GPSDestDistance' => [0x001A, ExifBuilder::RATIONAL, [[18, 1]]],
    ];

    private const IFD1 = [
        'TIFFNewSubfileType' => [0x00FE, ExifBuilder::LONG, [1]],
        'TIFFSubfileType' => [0x00FF, ExifBuilder::SHORT, [2]],
        'TIFFImageWidth' => [0x0100, ExifBuilder::LONG, [160]],
        'TIFFImageHeight' => [0x0101, ExifBuilder::LONG, [120]],
        'TIFFBitsPerSample' => [0x0102, ExifBuilder::SHORT, [8, 9, 10]],
        'TIFFCompression' => [0x0103, ExifBuilder::SHORT, [6]],
        'TIFFPhotometricInterpretation' => [0x0106, ExifBuilder::SHORT, [7]],
        'TIFFThreshholding' => [0x0107, ExifBuilder::SHORT, [3]],
        'TIFFCellWidth' => [0x0108, ExifBuilder::SHORT, [11]],
        'TIFFCellLength' => [0x0109, ExifBuilder::SHORT, [12]],
        'TIFFFillOrder' => [0x010A, ExifBuilder::SHORT, [1]],
        'TIFFImageDescription' => [0x010E, ExifBuilder::ASCII, "A small lake\0"],
        'TIFFMake' => [0x010F, ExifBuilder::ASCII, "Thumbnail maker\0"],
        'TIFFModel' => [0x0110, ExifBuilder::ASCII, "T1\0"],
        'TIFFOrientation' => [0x0112, ExifBuilder::SHORT, [8]],
        'TIFFSamplesPerPixel' => [0x0115, ExifBuilder::SHORT, [3]],
        'TIFFRowsPerStrip' => [0x0116, ExifBuilder::LONG, [120]],
        'TIFFMinSampleValue' => [0x0118, ExifBuilder::SHORT, [1, 2, 3]],
        'TIFFMaxSampleValue' => [0x0119, ExifBuilder::SHORT, [253, 254, 255]],
        'TIFFXResolution' => [0x011A, ExifBuilder::RATIONAL, [[73, 1]]],
        'TIFFYResolution' => [0x011B, ExifBuilder::RATIONAL, [[74, 1]]],
        'TIFFPlanarConfiguration' => [0x011C, ExifBuilder::SHORT, [2]],
        'TIFFGrayResponseUnit' => [0x0122, ExifBuilder::SHORT, [3]],
        'TIFFGrayResponseCurve' => [0x0123, ExifBuilder::SHORT, [5, 6, 7]],
        'TIFFResolutionUnit' => [0x0128, ExifBuilder::SHORT, [2]],
        'TIFFSoftware' => [0x0131, ExifBuilder::ASCII, "Thumbnailer\0"],
        'TIFFDateTime' => [0x0132, ExifBuilder::ASCII, "2001:02:03 04:05:09\0"],
        'TIFFArtist' => [0x013B, ExifBuilder::ASCII, "Somebody else\0"],
        'TIFFHostComputer' => [0x013C, ExifBuilder::ASCII, "localhost\0"],
        'TIFFColorMap' => [0x0140, ExifBuilder::SHORT, [1, 2, 3, 4]],
        'TIFFExtraSamples' => [0x0152, ExifBuilder::SHORT, [1, 2, 0]],
        'TIFFYCbCrCoefficients' => [0x0211, ExifBuilder::RATIONAL, [[1, 3], [2, 3], [4, 3]]],
        'TIFFYCbCrSubSampling' => [0x0212, ExifBuilder::SHORT, [2, 2]],
        'TIFFYCbCrPositioning' => [0x0213, ExifBuilder::SHORT, [2]],
        'TIFFReferenceBlackWhite' => [0x0214, ExifBuilder::RATIONAL, [[1, 1], [2, 1], [3, 1], [4, 1], [5, 1], [6, 1]]],
        'TIFFCopyright' => [0x8298, ExifBuilder::ASCII, "CC BY\0"],
        'TIFFUserComment' => [0x9286, ExifBuilder::ASCII, "Another comment\0"],
    ];

    private const EXIF_POINTER = 0x8769;
    private const GPS_POINTER = 0x8825;
    private const INTEROP_POINTER = 0xA005;

    /**
     * @return array<string, array{bool}>
     */
    public static function provideByteOrders(): array
    {
        return ['little endian' => [false], 'big endian' => [true]];
    }

    private function completeJpeg(bool $bigEndian): string
    {
        $exif = array_values(self::EXIF);
        $exif[] = [self::INTEROP_POINTER, ExifBuilder::DIRECTORY, array_values(self::INTEROP)];
        sort($exif);
        return JpegBuilder::file((new ExifBuilder($bigEndian))->segment(
            [
                ...array_values(self::IFD0),
                [self::EXIF_POINTER, ExifBuilder::DIRECTORY, $exif],
                [self::GPS_POINTER, ExifBuilder::DIRECTORY, array_values(self::GPS)],
            ],
            array_values(self::IFD1)
        ));
    }

    #[DataProvider('provideByteOrders')]
    public function testReadsEveryField(bool $bigEndian): void
    {
        $meta = $this->meta($this->completeJpeg($bigEndian));

        $this->assertSame($bigEndian ? 'Big Endian' : 'Little Endian', $meta->getExifField('ByteAlign'));
        foreach ([self::IFD0, self::EXIF, self::INTEROP, self::GPS, self::IFD1] as $directory) {
            foreach ($directory as $name => [, , $value]) {
                if (is_array($value)) {
                    $value = array_map(
                        static fn($v) => is_array($v) ? ['val' => $v[0] / $v[1], 'num' => $v[0], 'den' => $v[1]] : $v,
                        $value
                    );
                    $value = count($value) === 1 ? $value[0] : $value;
                }
                $this->assertSame($value, $meta->getExifField($name), $name);
            }
        }
    }

    #[DataProvider('provideByteOrders')]
    public function testSavingWithoutChangesKeepsTheFile(bool $bigEndian): void
    {
        $jpeg = $this->completeJpeg($bigEndian);

        $this->assertSavedAs($jpeg, $this->meta($jpeg));
    }

    public function testSavesOnlyAsManyValuesAsAllowed(): void
    {
        $jpeg = $this->completeJpeg(false);
        $meta = $this->meta($jpeg);
        $anyLength = ['ISOSpeedRatings', 'TIFFMinSampleValue', 'TIFFMaxSampleValue', 'TIFFGrayResponseCurve'];
        array_push($anyLength, 'TIFFColorMap', 'TIFFExtraSamples');
        $fixedTexts = ['EXIFVersion', 'FileSource', 'SceneType'];
        foreach ([self::IFD0, self::EXIF, self::INTEROP, self::GPS, self::IFD1] as $directory) {
            foreach ($directory as $name => [, , $value]) {
                if (is_string($value)) {
                    if (in_array($name, $fixedTexts, true) || preg_match('/^GPS(.*Ref|Status|MeasureMode)$/', $name)) {
                        $meta->setExifField($name, $value . 'more');
                    }
                } elseif (!in_array($name, $anyLength, true)) {
                    $value = array_map(static fn($v) => is_array($v) ? ['num' => $v[0], 'den' => $v[1]] : $v, $value);
                    $this->setField($meta, $name, [...$value, ...$value]);
                }
            }
        }

        $this->assertSavedAs($jpeg, $meta);
    }

    public function testOnlyTheFirstSegmentCounts(): void
    {
        $builder = new ExifBuilder();
        $meta = $this->meta(JpegBuilder::file(
            $builder->segment([self::IFD0['Make']]),
            $builder->segment([self::IFD0['Make'], self::IFD0['Model']])
        ));

        $this->assertSame("Maker\0", $meta->getExifField('Make'));
        $this->assertFalse($meta->getExifField('Model'));
    }

    /**
     * @return array<string, array{int, list<mixed>, mixed}>
     */
    public static function provideValues(): array
    {
        return [
            'byte' => [ExifBuilder::BYTE, [200], 200],
            'bytes' => [ExifBuilder::BYTE, [1, 2, 3, 4, 200], [1, 2, 3, 4, 200]],
            'short' => [ExifBuilder::SHORT, [0xABCD], 0xABCD],
            'shorts' => [ExifBuilder::SHORT, [1, 0xABCD, 3], [1, 0xABCD, 3]],
            'long' => [ExifBuilder::LONG, [0x89ABCDEF], 0x89ABCDEF],
            'longs' => [ExifBuilder::LONG, [1, 0x89ABCDEF, 3], [1, 0x89ABCDEF, 3]],
            'signed byte' => [ExifBuilder::SBYTE, [100], 100],
            'signed bytes' => [ExifBuilder::SBYTE, [1, 2, 3], [1, 2, 3]],
            'signed short' => [ExifBuilder::SSHORT, [0x1234], 0x1234],
            'signed shorts' => [ExifBuilder::SSHORT, [1, 0x1234, 3], [1, 0x1234, 3]],
            'signed long' => [ExifBuilder::SLONG, [0x12345678], 0x12345678],
            'signed longs' => [ExifBuilder::SLONG, [1, 0x12345678, 3], [1, 0x12345678, 3]],
            'rational' => [ExifBuilder::RATIONAL, [[3, 2]], ['val' => 1.5, 'num' => 3, 'den' => 2]],
            'rationals' => [
                ExifBuilder::RATIONAL,
                [[3, 2], [0, 2], [3, 0]],
                [
                    ['val' => 1.5, 'num' => 3, 'den' => 2],
                    ['val' => 0, 'num' => 0, 'den' => 2],
                    ['val' => 0, 'num' => 3, 'den' => 0],
                ],
            ],
            'rational zero' => [ExifBuilder::RATIONAL, [[0, 2]], ['val' => 0, 'num' => 0, 'den' => 2]],
            'rational without denominator' => [ExifBuilder::RATIONAL, [[3, 0]], ['val' => 0, 'num' => 3, 'den' => 0]],
            'signed rational' => [ExifBuilder::SRATIONAL, [[3, 2]], ['val' => 1.5, 'num' => 3, 'den' => 2]],
            'signed rationals' => [
                ExifBuilder::SRATIONAL,
                [[3, 2], [0, 2], [3, 0]],
                [
                    ['val' => 1.5, 'num' => 3, 'den' => 2],
                    ['val' => 0, 'num' => 0, 'den' => 2],
                    ['val' => 0, 'num' => 3, 'den' => 0],
                ],
            ],
            'signed rational zero' => [ExifBuilder::SRATIONAL, [[0, 2]], ['val' => 0, 'num' => 0, 'den' => 2]],
            'signed rational without denominator' => [
                ExifBuilder::SRATIONAL,
                [[3, 0]],
                ['val' => 0, 'num' => 3, 'den' => 0],
            ],
        ];
    }

    /**
     * @param list<mixed> $values
     */
    #[DataProvider('provideValues')]
    public function testReadsEveryType(int $type, array $values, mixed $expected): void
    {
        foreach ([false, true] as $bigEndian) {
            $exif = (new ExifBuilder($bigEndian))->segment([[0x010F, $type, $values], self::IFD0['Model']]);
            $meta = $this->meta(JpegBuilder::file($exif));

            $this->assertSame($expected, $meta->getExifField('Make'));
            $this->assertSame("M1\0", $meta->getExifField('Model'));
        }
    }

    public function testCoordinatesAsText(): void
    {
        $meta = $this->meta($this->completeJpeg(false));

        $this->assertSame('49, 11, 30.5', $meta->getField('Exif.GPSLatitude'));
    }

    public function testFloatsStayBinary(): void
    {
        $meta = $this->meta(JpegBuilder::file((new ExifBuilder())->segment([
            [0x010F, ExifBuilder::FLOAT, [1.5]],
            [0x0110, ExifBuilder::DOUBLE, [2.5, 3.5]],
            self::IFD0['Orientation'],
        ])));

        $this->assertSame(pack('g', 1.5), $meta->getExifField('Make'));
        $this->assertSame(pack('ee', 2.5, 3.5), $meta->getExifField('Model'));
        $this->assertSame(6, $meta->getExifField('Orientation'));
    }

    public function testRepeatedTagsBecomeAList(): void
    {
        $meta = $this->meta(JpegBuilder::file((new ExifBuilder())->segment([
            [0x010F, ExifBuilder::ASCII, 'one'],
            [0x010F, ExifBuilder::ASCII, 'two'],
            [0x010F, ExifBuilder::ASCII, 'three'],
            [0x011A, ExifBuilder::RATIONAL, [[3, 2]]],
        ])));

        $this->assertSame(['one', 'two', 'three'], $meta->getExifField('Make'));
        $this->assertSame('one, two, three', $meta->getField('Exif.Make'));
        $this->assertSame('1.5', $meta->getField('Exif.XResolution'));
    }

    public function testUnknownTagsAreSkipped(): void
    {
        $meta = $this->meta(JpegBuilder::file((new ExifBuilder())->segment([
            [0x0001, ExifBuilder::ASCII, 'unknown text'],
            self::IFD0['Make'],
        ])));

        $this->assertSame("Maker\0", $meta->getExifField('Make'));
        $this->assertSame(['ByteAlign', 'Make'], array_keys($meta->getRawInfo()['exif']));
    }

    public function testThumbnail(): void
    {
        $jpeg = JpegBuilder::file(
            (new ExifBuilder())->segment(
                [self::IFD0['Make']],
                [
                    [0x0111, ExifBuilder::LONG, [8]],
                    [0x0117, ExifBuilder::LONG, [5]],
                    [0x0201, ExifBuilder::BLOB, 'EXIF thumbnail'],
                    [0x0202, ExifBuilder::LONG, [14]],
                ]
            ),
            JpegBuilder::photoshop(
                JpegBuilder::resource(0x040C, pack('NNN', 1, 160, 120) . str_repeat('.', 16) . 'Adobe thumbnail')
            )
        );

        $this->assertSame('EXIF thumbnail', $this->meta($jpeg)->getExifField('JFIFThumbnail'));
        $this->assertSame("\1\0\x0F\1\2", $this->meta($jpeg)->getExifField('TIFFStrips'));
        $this->assertSame('exif', $this->meta($jpeg)->hasThumbnail());
        $this->assertSame('exif', $this->meta($jpeg)->hasThumbnail('exif'));
        $this->assertNotFalse($this->meta($jpeg)->hasThumbnail('adobe'));
        $this->expectOutputString('EXIF thumbnail, EXIF thumbnail, Adobe thumbnail');
        $this->assertTrue($this->meta($jpeg)->sendThumbnail());
        echo ', ';
        $this->assertTrue($this->meta($jpeg)->sendThumbnail('exif'));
        echo ', ';
        $this->assertTrue($this->meta($jpeg)->sendThumbnail('adobe'));
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function provideIncompleteThumbnails(): array
    {
        return ['no offset' => [0x0202, 0x0117], 'no length' => [0x0201, 0x0111]];
    }

    #[DataProvider('provideIncompleteThumbnails')]
    public function testIncompleteThumbnail(int $thumbnailTag, int $stripsTag): void
    {
        $meta = $this->meta(JpegBuilder::file((new ExifBuilder())->segment([], [
            [$stripsTag, ExifBuilder::LONG, [8]],
            [$thumbnailTag, ExifBuilder::LONG, [8]],
        ])));

        $this->assertFalse($meta->getExifField('JFIFThumbnail'));
        $this->assertFalse($meta->getExifField('TIFFStrips'));
        $this->assertFalse($meta->hasThumbnail());
        $this->assertFalse($meta->hasThumbnail('exif'));
        $this->assertFalse($meta->sendThumbnail('exif'));
    }

    public function testSavingAnImageWithThumbnailKeepsTheOtherFields(): void
    {
        $meta = $this->meta(JpegBuilder::file((new ExifBuilder())->segment(
            [self::IFD0['Make']],
            [self::IFD1['TIFFCompression'], [0x0201, ExifBuilder::BLOB, 'thumbnail'], [0x0202, ExifBuilder::LONG, [9]]]
        )));
        $meta->setField('Model', 'New model');

        $this->assertTrue($this->save($meta));
        $saved = new JpegMeta($this->file);
        $this->assertSame("Maker\0", $saved->getExifField('Make'));
        $this->assertSame('New model', $saved->getExifField('Model'));
        $this->assertSame(6, $saved->getExifField('TIFFCompression'));
    }

    /**
     * @return array<string, array{string, mixed, int, int, string|list<mixed>}>
     */
    public static function provideChanges(): array
    {
        $one = ['num' => 1, 'den' => 2];
        $two = ['num' => 3, 'den' => 4];
        $three = ['num' => 5, 'den' => 6];
        $pairs = [[1, 2], [3, 4], [5, 6]];
        $six = [...$pairs, ...$pairs];
        $fields = [$one, $two, $three];
        $sixFields = [...$fields, ...$fields];
        return [
            'text' => ['Make', 'Other', 0x010F, ExifBuilder::ASCII, 'Other'],
            'number as text' => ['Make', 123456, 0x010F, ExifBuilder::ASCII, '123456'],
            'first of several texts' => ['Make', ['First', 'Second'], 0x010F, ExifBuilder::ASCII, 'First'],
            'date is padded' => [
                'DateTime',
                '2001:02:03 04:05:06',
                0x0132,
                ExifBuilder::ASCII,
                "2001:02:03 04:05:06\0",
            ],
            'date is cut' => [
                'DateTime',
                '2001:02:03 04:05:06+01:00',
                0x0132,
                ExifBuilder::ASCII,
                '2001:02:03 04:05:06+',
            ],
            'short' => ['Orientation', '3', 0x0112, ExifBuilder::SHORT, [3]],
            'only the first short' => ['Orientation', [3, 4], 0x0112, ExifBuilder::SHORT, [3]],
            'missing shorts' => ['YCbCrSubSampling', 2, 0x0212, ExifBuilder::SHORT, [2, 0]],
            'rational' => ['XResolution', ['val' => 0.5, ...$one], 0x011A, ExifBuilder::RATIONAL, [[1, 2]]],
            'only the first rational' => ['XResolution', [$one, $two], 0x011A, ExifBuilder::RATIONAL, [[1, 2]]],
            'missing rationals' => [
                'YCbCrCoefficients',
                [$one],
                0x0211,
                ExifBuilder::RATIONAL,
                [[1, 2], [0, 0], [0, 0]],
            ],
            'rational without parts' => ['XResolution', 5, 0x011A, ExifBuilder::RATIONAL, [[0, 0]]],
            'white point' => ['WhitePoint', [$one, $two], 0x013E, ExifBuilder::RATIONAL, [[1, 2], [3, 4]]],
            'chromaticities' => ['PrimaryChromaticities', $sixFields, 0x013F, ExifBuilder::RATIONAL, $six],
            'coefficients' => ['YCbCrCoefficients', $fields, 0x0211, ExifBuilder::RATIONAL, $pairs],
            'reference' => ['ReferenceBlackWhite', $sixFields, 0x0214, ExifBuilder::RATIONAL, $six],
        ];
    }

    /**
     * @param string|list<mixed> $expected
     */
    #[DataProvider('provideChanges')]
    public function testSavesChanges(string $field, mixed $value, int $tag, int $type, string|array $expected): void
    {
        foreach ([false, true] as $bigEndian) {
            $builder = new ExifBuilder($bigEndian);
            $meta = $this->meta(JpegBuilder::file($builder->segment([self::IFD0['Copyright']])));
            $this->setField($meta, $field, $value);

            $this->assertSavedAs(
                JpegBuilder::file($builder->segment([[$tag, $type, $expected], self::IFD0['Copyright']])),
                $meta
            );
        }
    }

    public function testSavesChangesInTheOtherDirectories(): void
    {
        $fields = [['num' => 1, 'den' => 2], ['num' => 3, 'den' => 4], ['num' => 5, 'den' => 6]];
        $pairs = [[1, 2], [3, 4], [5, 6]];
        $meta = $this->meta(JpegBuilder::file());
        $changes = [
            'EXIFVersion' => '023012',
            'ComponentsConfiguration' => "\1",
            'ShutterSpeedValue' => 5,
            'BrightnessValue' => [$fields[0], $fields[1]],
            'PixelXDimension' => [100, 200],
            'GPSVersionID' => [2, 300],
            'GPSLatitudeRef' => 'North',
            'GPSLatitude' => $fields,
            'GPSLongitude' => $fields,
            'GPSTimeStamp' => $fields,
            'GPSDestLatitude' => $fields,
            'GPSDestLongitude' => $fields,
            'TIFFYCbCrCoefficients' => $fields,
            'TIFFReferenceBlackWhite' => [...$fields, ...$fields],
        ];
        foreach ($changes as $field => $value) {
            $this->setField($meta, $field, $value);
        }

        $this->assertSavedAs(
            JpegBuilder::file((new ExifBuilder())->segment(
                [
                    [self::EXIF_POINTER, ExifBuilder::DIRECTORY, [
                        [0x9000, ExifBuilder::UNDEFINED, '0230'],
                        [0x9101, ExifBuilder::UNDEFINED, "\1\0\0\0"],
                        [0x9201, ExifBuilder::SRATIONAL, [[0, 0]]],
                        [0x9203, ExifBuilder::SRATIONAL, [[1, 2]]],
                        [0xA002, ExifBuilder::LONG, [100]],
                    ]],
                    [self::GPS_POINTER, ExifBuilder::DIRECTORY, [
                        [0x0000, ExifBuilder::BYTE, [2, 44, 0, 0]],
                        [0x0001, ExifBuilder::ASCII, 'No'],
                        [0x0002, ExifBuilder::RATIONAL, $pairs],
                        [0x0004, ExifBuilder::RATIONAL, $pairs],
                        [0x0007, ExifBuilder::RATIONAL, $pairs],
                        [0x0014, ExifBuilder::RATIONAL, $pairs],
                        [0x0016, ExifBuilder::RATIONAL, $pairs],
                    ]],
                ],
                [[0x0211, ExifBuilder::RATIONAL, $pairs], [0x0214, ExifBuilder::RATIONAL, [...$pairs, ...$pairs]]]
            )),
            $meta
        );
    }

    /**
     * The fields also take numbers and lists, as they are read, but JpegMeta documents only strings
     */
    private function setField(JpegMeta $meta, string $field, mixed $value): void
    {
        $this->assertTrue($meta->setExifField($field, $value)); // @phpstan-ignore argument.type
    }

    public function testEmptyListsAreNotSaved(): void
    {
        $builder = new ExifBuilder();
        $meta = $this->meta(JpegBuilder::file($builder->segment([self::IFD0['Make'], self::IFD0['Orientation']])));
        $this->setField($meta, 'Orientation', []);

        $this->assertSavedAs(JpegBuilder::file($builder->segment([self::IFD0['Make']])), $meta);
    }

    public function testDeletesFields(): void
    {
        $builder = new ExifBuilder();
        $meta = $this->meta(JpegBuilder::file($builder->segment([
            self::IFD0['Make'],
            self::IFD0['Model'],
            self::IFD0['Artist'],
        ])));
        $this->assertSame('Maker', $meta->getField('Make'));

        $this->assertTrue($meta->deleteField('Make'));
        $this->assertTrue($meta->deleteField('EXIF.Model'));
        $this->assertTrue($meta->deleteField('Exif.Nothing'));
        $this->assertFalse($meta->getExifField('Make'));
        $this->assertSavedAs(JpegBuilder::file($builder->segment([self::IFD0['Artist']])), $meta);
    }

    public function testDatesGetTheExifFormat(): void
    {
        $meta = $this->meta(JpegBuilder::file());

        $this->assertTrue($meta->setField('Exif.DateTimeOriginal', '2001-02-03 04:05:06'));
        $this->assertTrue($meta->setField('datetime', '@0'));
        $this->assertTrue($meta->setField('Exif.DateTimeDigitized', '2001:02:03 whatever'));
        $this->assertTrue($meta->setField('Exif.Software', '2001-02-03 04:05:06'));
        $this->assertTrue($meta->setField('Exif.Make', 'M'));
        $this->assertSame('2001:02:03 04:05:06', $meta->getExifField('DateTimeOriginal'));
        $this->assertSame(date('Y:m:d H:i:s', 0), $meta->getExifField('datetime'));
        $this->assertSame('2001:02:03 whatever', $meta->getExifField('DateTimeDigitized'));
        $this->assertSame('2001-02-03 04:05:06', $meta->getExifField('Software'));
        $this->assertSame('M', $meta->getExifField('Make'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideUnexpectedData(): array
    {
        $data = (new ExifBuilder())->data([self::IFD0['Make']]);
        return [
            'another signature' => [substr_replace($data, 'XXXX', 0, 4)],
            'only a part of the signature' => ['Exif'],
            'unknown byte order' => [substr_replace($data, 'XX', 6, 2)],
            'no TIFF header' => [substr_replace($data, 'XX', 8, 2)],
            'directory inside the header' => [substr_replace($data, "\7\0\0\0", 10, 4)],
        ];
    }

    #[DataProvider('provideUnexpectedData')]
    public function testUnexpectedData(string $data): void
    {
        $meta = $this->meta(JpegBuilder::file(JpegBuilder::segment(JpegBuilder::APP1, $data)));

        $this->assertFalse($meta->getExifField('Make'));
        $this->assertSame('', $meta->getField('Exif.Make'));
    }

    /**
     * @return array<string, array{int}>
     */
    public static function provideUnknownTypes(): array
    {
        return ['too low' => [0], 'too high' => [13]];
    }

    #[DataProvider('provideUnknownTypes')]
    public function testUnknownTypeEndsTheDirectory(int $type): void
    {
        $meta = $this->meta(JpegBuilder::file((new ExifBuilder())->segment([
            self::IFD0['Make'],
            [0x0110, $type, ''],
            self::IFD0['Artist'],
        ])));

        $this->assertSame("Maker\0", $meta->getExifField('Make'));
        $this->assertFalse($meta->getExifField('Model'));
        $this->assertFalse($meta->getExifField('Artist'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function provideDamagedData(): array
    {
        $data = (new ExifBuilder())->data([self::IFD0['Make']]);
        return [
            'only the signature' => ["Exif\0\0", 'Requested short at 6.'],
            'half a number' => ["Exif\0\0I", 'Requested short at 6.'],
            'half an offset' => [substr($data, 0, 13), 'Requested long at 10.'],
            'missing value' => [substr($data, 0, 32), 'Got 0 instead of 6 bytes at offset 32.'],
            'cut value' => [substr($data, 0, 35), 'image.jpg. Got 3 instead of 6 bytes at offset 32.'],
        ];
    }

    #[DataProvider('provideDamagedData')]
    public function testDamagedDataIsLogged(string $data, string $message): void
    {
        $meta = $this->meta(JpegBuilder::file(
            JpegBuilder::segment(JpegBuilder::APP1, $data),
            JpegBuilder::frame(20, 10)
        ));

        $this->assertLogs($message, fn() => $this->assertFalse($meta->getExifField('Make')));
        $this->assertFalse($meta->getExifField('ByteAlign'));
        $this->assertSame(20, $meta->getWidth());
    }
}
