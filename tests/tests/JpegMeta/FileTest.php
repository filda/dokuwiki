<?php

namespace dokuwiki\test\JpegMeta;

use dokuwiki\test\mock\ExifBuilder;
use dokuwiki\test\mock\JpegBuilder;
use JpegMeta;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The structure of the file, the image itself and saving
 */
class FileTest extends JpegMetaTestCase
{
    private const MAKE = [0x010F, ExifBuilder::ASCII, 'Maker'];

    public function testBasicInfo(): void
    {
        $meta = $this->meta(JpegBuilder::file(JpegBuilder::frame(20, 10)));
        touch($this->file, 1_000_000_000);
        clearstatcache();

        $size = (int)filesize($this->file);
        $this->assertSame([
            'Name' => 'image.jpg',
            'Size' => $size,
            'NiceSize' => $size . 'B',
            'Format' => 'Baseline JPEG',
            'ColorMode' => 'Color',
            'Width' => 20,
            'Height' => 10,
            'DimStr' => "width='20' height='10'",
            'DateTime' => 1_000_000_000,
            'DateTimeStr' => date('Y-m-d H:i:s', 1_000_000_000),
            'HasThumbnail' => false,
        ], $meta->getBasicInfo());
    }

    public function testBasicInfoOfAGrayImageFromAnUrl(): void
    {
        $url = 'data:image/jpeg;base64,' . base64_encode(JpegBuilder::file(JpegBuilder::frame(20, 10, 1)));
        $info = (new JpegMeta($url))->getBasicInfo();

        $this->assertIsArray($info);
        $this->assertSame($url, $info['Url']);
        $this->assertSame('???KB', $info['NiceSize']);
        $this->assertArrayNotHasKey('Size', $info);
        $this->assertSame('B&W', $info['ColorMode']);
        $this->assertSame(20, $info['Width']);
    }

    public function testRawInfo(): void
    {
        $meta = $this->meta(JpegBuilder::file(
            JpegBuilder::jfif(1, 300, 72, 3, 4),
            JpegBuilder::frame(300, 1000)
        ));

        $info = $meta->getRawInfo();
        $this->assertSame($info, $meta->getField('Simple.Raw'));
        $this->assertSame($this->file, $info['file']['Path']);
        $this->assertSame([
            'Version' => '1.02',
            'Units' => 'dpi',
            'XDensity' => 300,
            'YDensity' => 72,
            'ThumbnailWidth' => 3,
            'ThumbnailHeight' => 4,
        ], $info['jfif']);
        $this->assertSame([
            'Format' => 'Baseline',
            'SamplePrecision' => 8,
            'ImageHeight' => 1000,
            'ImageWidth' => 300,
            'ColorChannels' => 3,
        ], $info['sof']);
        $this->assertFalse($info['exif']);
        $this->assertFalse($info['xmp']);
        $this->assertFalse($info['adobe']);
        $this->assertFalse($info['iptc']);
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function provideUnits(): array
    {
        return ['none' => [0, 'pixels'], 'inches' => [1, 'dpi'], 'cm' => [2, 'dpcm'], 'other' => [3, 'unknown']];
    }

    #[DataProvider('provideUnits')]
    public function testJfifUnits(int $units, string $name): void
    {
        $meta = $this->meta(JpegBuilder::file(
            JpegBuilder::segment(JpegBuilder::APP0, 'JFX'),
            JpegBuilder::segment(JpegBuilder::APP0, 'JFXX is an extension'),
            JpegBuilder::jfif($units, 1, 1),
            JpegBuilder::jfif(4, 2, 2)
        ));

        $this->assertSame($name, $meta->getRawInfo()['jfif']['Units']);
        $this->assertSame(1, $meta->getRawInfo()['jfif']['XDensity']);
    }

    public function testDamagedJfifDataIsLogged(): void
    {
        $meta = $this->meta(JpegBuilder::file(
            JpegBuilder::segment(JpegBuilder::APP0, "JFIF\0\1\2"),
            JpegBuilder::frame(20, 10)
        ));

        $this->assertLogs('Requested byte at 7.', fn() => $this->assertFalse($meta->getRawInfo()['jfif']));
        $this->assertSame(20, $meta->getWidth());
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function provideFrames(): array
    {
        return [
            'SOF0' => [0xC0, 'Baseline JPEG'],
            'SOF1' => [0xC1, 'Progessive JPEG'],
            'SOF2' => [0xC2, 'Non-baseline JPEG'],
            'SOF9' => [0xC9, 'Arithmetic JPEG'],
        ];
    }

    #[DataProvider('provideFrames')]
    public function testFrameFormats(int $marker, string $format): void
    {
        $meta = $this->meta(JpegBuilder::file(JpegBuilder::frame(20, 10, 3, $marker)));

        $this->assertSame($format, $meta->getBasicInfo()['Format']);
        $this->assertSame(20, $meta->getWidth());
        $this->assertSame(10, $meta->getHeight());
    }

    public function testSizeWithoutReadingOtherFieldsFirst(): void
    {
        $jpeg = JpegBuilder::file(JpegBuilder::frame(20, 10));

        $this->assertSame(20, $this->meta($jpeg)->getWidth());
        $this->assertSame(10, $this->meta($jpeg)->getHeight());
    }

    public function testSizeComesFromTheExifDataWhenThereIsNoFrame(): void
    {
        $exif = (new ExifBuilder())->segment([[0x8769, ExifBuilder::DIRECTORY, [
            [0xA002, ExifBuilder::SHORT, [20]],
            [0xA003, ExifBuilder::SHORT, [10]],
        ]]]);

        $this->assertSame(20, $this->meta(JpegBuilder::file($exif))->getWidth());
        $this->assertSame(10, $this->meta(JpegBuilder::file($exif))->getHeight());
        $this->assertFalse($this->meta(JpegBuilder::file())->getWidth());
        $this->assertFalse($this->meta(JpegBuilder::file())->getHeight());
    }

    public function testDamagedFrameIsLogged(): void
    {
        $meta = $this->meta(JpegBuilder::file(JpegBuilder::segment(JpegBuilder::SOF0, "\x08\0\x0A\0")));

        $this->assertLogs('Requested short at 3.', fn() => $this->assertFalse($meta->getWidth()));
        $this->assertFalse($meta->getHeight());
    }

    /**
     * @return array<string, array{int, int, int, int, float|int}>
     */
    public static function provideResizing(): array
    {
        return [
            'landscape too wide' => [200, 100, 100, 0, 0.5],
            'landscape as wide as allowed' => [200, 100, 200, 0, 1],
            'landscape fits' => [200, 100, 300, 0, 1],
            'landscape only too high' => [200, 100, 300, 50, 0.5],
            'landscape as high as allowed' => [200, 100, 300, 100, 1],
            'portrait too high' => [100, 200, 100, 0, 0.5],
            'portrait as high as allowed' => [100, 200, 200, 0, 1],
            'portrait fits' => [100, 200, 300, 0, 1],
            'portrait only too wide' => [100, 200, 50, 300, 0.5],
            'portrait as wide as allowed' => [100, 200, 100, 300, 1],
            'square' => [100, 100, 50, 80, 0.5],
        ];
    }

    #[DataProvider('provideResizing')]
    public function testResizeRatio(int $width, int $height, int $maxWidth, int $maxHeight, float|int $ratio): void
    {
        $meta = $this->meta(JpegBuilder::file(JpegBuilder::frame($width, $height)));

        $this->assertSame($ratio, $meta->getResizeRatio($maxWidth, $maxHeight));
    }

    public function testResizeRatioWithoutAMaximumHeight(): void
    {
        $meta = $this->meta(JpegBuilder::file(JpegBuilder::frame(200, 100)));

        $this->assertSame(0.5, $meta->getResizeRatio(100));
        $this->assertSame(1, $meta->getResizeRatio(300));
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function provideImageTypes(): array
    {
        $iff = 'FORM' . pack('N', 48) . 'ILBMBMHD' . pack('NnnnnC', 20, 20, 10, 0, 0, 1) . str_repeat("\0", 11);
        $swfSize = "\x50\x00\xC8\x00\x06\x40" . implode('', range("\0", "\xFF"));
        $jpc = "\xFF\x4F\xFF\x51" . pack('nnNN', 47, 0, 20, 10) . str_repeat("\0", 24) . pack('n', 3) .
            str_repeat("\7\1\1", 3);
        $tiff = "\x2A\0\x08\0\0\0\2\0" . pack('vvVV', 0x0100, 4, 1, 20) . pack('vvVV', 0x0101, 4, 1, 10) . "\0\0\0\0";
        $tiffBig = "\0\x2A\0\0\0\x08\0\2" .
            pack('nnNN', 0x0100, 4, 1, 20) . pack('nnNN', 0x0101, 4, 1, 10) . "\0\0\0\0";
        return [
            'GIF' => ['GIF89a' . pack('vv', 20, 10) . "\0\0\0", 'image/gif', 'GIF'],
            'JPEG' => [JpegBuilder::file(JpegBuilder::frame(20, 10)), 'image/jpeg', 'JPEG'],
            'PNG' => [
                "\x89PNG\r\n\x1A\n" . pack('N', 13) . 'IHDR' . pack('NN', 20, 10) . "\x08\0\0\0\0",
                'image/png',
                'PNG',
            ],
            'PSD' => ['8BPS' . pack('nNnnNNnn', 1, 0, 0, 3, 10, 20, 8, 3), 'image/psd', 'PSD'],
            'BMP' => [
                'BM' . pack('VVVVVVvvV', 54, 0, 54, 40, 20, 10, 1, 24, 0) . str_repeat("\0", 20),
                'image/bmp',
                'BMP',
            ],
            'TIFF little endian' => ['II' . $tiff, 'image/tiff', 'TIFF (Intel)'],
            'TIFF big endian' => ['MM' . $tiffBig, 'image/tiff', 'TIFF (Motorola)'],
            'IFF' => [$iff, 'image/iff', 'IFF'],
            'SWF' => ["FWS\5\0\0\0\0" . $swfSize, 'application/x-shockwave-flash', 'SWF'],
            'SWC' => ["CWS\6\0\0\0\0" . gzcompress($swfSize), 'application/x-shockwave-flash', 'SWC'],
            'JPC' => [$jpc, 'application/octet-stream', 'JPC'],
            'JP2' => [
                "\0\0\0\x0CjP  \r\n\x87\n" . pack('N', strlen($jpc) + 8) . 'jp2c' . $jpc,
                'image/jp2',
                'JP2',
            ],
            'XBM' => ["#define a_width 20\n#define a_height 10\n", 'image/xbm', 'XBM'],
            'WBMP' => ["\0\0\x14\x0A" . str_repeat("\0", 30), 'image/vnd.wap.wbmp', 'WBMP'],
        ];
    }

    #[DataProvider('provideImageTypes')]
    public function testFileInfoOfAnyImage(string $image, string $mime, string $format): void
    {
        $meta = $this->meta($image);

        $this->assertSame($mime, $meta->getFileField('Mime'));
        $this->assertSame($format, $meta->getFileField('Format'));
        $this->assertSame(20, $meta->getFileField('Width'));
        $this->assertSame(10, $meta->getFileField('Height'));
        $this->assertFalse($meta->getFileField('Nothing'));
    }

    public function testImageTypesWithoutAName(): void
    {
        $meta = $this->meta("\0\0\1\0\1\0\x14\x0A\0\0\1\0\x18\0\0\0\0\0\x16\0\0\0");

        $this->assertSame('image/unknown', $meta->getFileField('Mime'));
        $this->assertFalse($meta->getFileField('Format'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideOtherFiles(): array
    {
        $segments = (new ExifBuilder())->segment([self::MAKE]) . JpegBuilder::SCAN;
        return [
            'empty' => [''],
            'text' => ['Just a longer text'],
            'first byte differs' => ["\xFE\xD8" . $segments],
            'second byte differs' => ["\xFF\xD9" . $segments],
            'nothing but the signature' => ["\xFF\xD8"],
        ];
    }

    #[DataProvider('provideOtherFiles')]
    public function testOtherFilesHaveNoMetadata(string $data): void
    {
        $meta = $this->meta($data);
        $calls = [
            static fn() => $meta->getRawInfo(),
            static fn() => $meta->getBasicInfo(),
            static fn() => $meta->getWidth(),
            static fn() => $meta->getHeight(),
            static fn() => $meta->getDimStr(),
            static fn() => $meta->hasThumbnail(),
            static fn() => $meta->hasThumbnail('adobe'),
            static fn() => $meta->sendThumbnail(),
            static fn() => $meta->sendThumbnail('adobe'),
            static fn() => $meta->getExifField('Make'),
            static fn() => $meta->getXmpField('dc:title'),
            static fn() => $meta->getAdobeField('ImageURL'),
            static fn() => $meta->getIPTCField('Headline'),
            static fn() => $meta->deleteExifField('Make'),
            static fn() => $meta->deleteAdobeField('ImageURL'),
            static fn() => $meta->deleteIPTCField('Headline'),
            static fn() => $meta->setExifField('Make', 'Maker'),
            static fn() => $meta->setAdobeField('ImageURL', 'https://example.com/'),
            static fn() => $meta->setIPTCField('Headline', 'New'),
        ];

        foreach ($calls as $number => $call) {
            $this->assertFalse($this->withoutNotices($call), "call $number");
        }
    }

    public function testFillBytesAndEmptySegmentsAreSkipped(): void
    {
        $exif = (new ExifBuilder())->segment([self::MAKE]);
        $comment = JpegBuilder::segment(JpegBuilder::COMMENT, '');
        $meta = $this->meta(JpegBuilder::file("\xFF\xFF", $exif, $comment, JpegBuilder::frame(20, 10)));

        $this->assertSame('Maker', $meta->getExifField('Make'));
        $this->assertSame(20, $meta->getWidth());
        $this->assertSavedAs(JpegBuilder::file($exif, JpegBuilder::frame(20, 10)), $meta);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideDamagedFiles(): array
    {
        $lost = JpegBuilder::frame(20, 10) . JpegBuilder::SCAN;
        return [
            'nothing follows' => [''],
            'data between the segments' => ['x' . $lost],
            'only data' => ['xxx'],
            'marker without a length' => ["\xFF\xFE"],
            'marker with half a length' => ["\xFF\xFE\0"],
            'length too short' => ["\xFF\xFE\0\1" . $lost],
        ];
    }

    #[DataProvider('provideDamagedFiles')]
    public function testDamagedFilesKeepWhatCameBefore(string $rest): void
    {
        $exif = (new ExifBuilder())->segment([self::MAKE]);
        $meta = $this->meta("\xFF\xD8" . $exif . $rest);

        $this->assertSame('Maker', $meta->getExifField('Make'));
        $this->assertFalse($meta->getWidth());
        $this->assertFalse($this->save($meta, $this->dir . '/copy.jpg'));
        $this->assertSame("\xFF\xD8" . $exif, file_get_contents($this->dir . '/copy.jpg'));
    }

    public function testNewMetadataGoesBehindTheApplicationSegments(): void
    {
        $meta = $this->meta(JpegBuilder::file(
            JpegBuilder::jfif(1, 72, 72),
            JpegBuilder::segment(0xEF, 'other application'),
            JpegBuilder::segment(JpegBuilder::COMMENT, 'comment'),
            JpegBuilder::frame(20, 10)
        ));
        $meta->setField('Iptc.Headline', 'Headline');
        $meta->setField('Make', 'Maker');

        $this->assertSavedAs(JpegBuilder::file(
            JpegBuilder::jfif(1, 72, 72),
            JpegBuilder::segment(0xEF, 'other application'),
            (new ExifBuilder())->segment([self::MAKE]),
            JpegBuilder::photoshop(JpegBuilder::iptc([0x69, 'Headline'])),
            JpegBuilder::segment(JpegBuilder::COMMENT, 'comment'),
            JpegBuilder::frame(20, 10)
        ), $meta);
        $this->assertSame(['.', '..', 'image.jpg'], scandir($this->dir));
    }

    public function testSavingWithoutMetadataKeepsTheFile(): void
    {
        $jpeg = JpegBuilder::file(JpegBuilder::jfif(1, 72, 72), JpegBuilder::frame(20, 10)) . str_repeat('more', 10000);

        $this->assertSavedAs($jpeg, $this->meta($jpeg));
    }

    public function testSavesACopy(): void
    {
        $jpeg = JpegBuilder::file(JpegBuilder::frame(20, 10));
        $meta = $this->meta($jpeg);
        $meta->setField('Make', 'Maker');

        $this->assertTrue($this->save($meta, $this->dir . '/copy.jpg'));
        $this->assertSame($jpeg, file_get_contents($this->file));
        $this->assertSame('Maker', (new JpegMeta($this->dir . '/copy.jpg'))->getField('Make'));
    }

    public function testSavesACopyOfAnUrl(): void
    {
        $exif = (new ExifBuilder())->segment([[0x010F, ExifBuilder::ASCII, 'Old maker']]);
        $meta = new JpegMeta('data:image/jpeg;base64,' . base64_encode(JpegBuilder::file($exif)));
        $meta->setField('Make', 'Maker');

        $this->assertTrue($this->save($meta, $this->file));
        $this->assertSame(
            JpegBuilder::file((new ExifBuilder())->segment([self::MAKE])),
            file_get_contents($this->file)
        );
    }

    public function testCopiesThatCannotBeSaved(): void
    {
        $missing = new JpegMeta($this->dir . '/missing.jpg');
        $this->assertFalse($this->save($missing, $this->file));
        $this->assertFileDoesNotExist($this->file);

        $meta = $this->meta(JpegBuilder::file());
        $this->assertFalse($this->save($meta, $this->dir . '/missing/copy.jpg'));

        $this->assertFalse($this->save($this->meta('no image'), $this->dir . '/copy.jpg'));
    }

    /**
     * @return array<string, array{int, int, string|int}>
     */
    public static function provideShutterSpeeds(): array
    {
        return ['fraction' => [1, 250, '1/250'], 'whole seconds' => [2, 1, 2]];
    }

    #[DataProvider('provideShutterSpeeds')]
    public function testShutterSpeed(int $numerator, int $denominator, string|int $speed): void
    {
        $meta = $this->meta(JpegBuilder::file((new ExifBuilder())->segment([[0x8769, ExifBuilder::DIRECTORY, [
            [0x829A, ExifBuilder::RATIONAL, [[$numerator, $denominator]]],
        ]]])));

        $this->assertSame($speed, $meta->getShutterSpeed());
        $this->assertSame((string)$speed, $meta->getField('Simple.ShutterSpeed'));
    }

    public function testNoShutterSpeed(): void
    {
        $this->assertSame('', $this->meta(JpegBuilder::file())->getShutterSpeed());
    }

    public function testCameraOfTheThumbnail(): void
    {
        $meta = $this->meta(JpegBuilder::file((new ExifBuilder())->segment([], [
            self::MAKE,
            [0x0110, ExifBuilder::ASCII, 'Model'],
        ])));

        $this->assertSame('Maker Model', $meta->getCamera());
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function provideTitles(): array
    {
        return [
            'headline' => [0, 'headline'],
            'caption' => [1, 'caption'],
            'XMP' => [2, 'xmp title'],
            'EXIF comment' => [3, 'exif comment'],
            'thumbnail comment' => [4, 'thumbnail comment'],
            'thumbnail description' => [5, 'thumbnail description'],
            'file name' => [6, 'image.jpg'],
        ];
    }

    /**
     * @param int $skip how many of the preferred sources are missing
     */
    #[DataProvider('provideTitles')]
    public function testTitleSources(int $skip, string $title): void
    {
        $iptc = array_slice([[0x69, 'headline'], [0x78, 'caption']], $skip);
        $comment = [0x9286, ExifBuilder::UNDEFINED, 'exif comment'];
        $thumbnailComment = [0x9286, ExifBuilder::ASCII, 'thumbnail comment'];
        $description = [0x010E, ExifBuilder::ASCII, 'thumbnail description'];
        $meta = $this->meta(JpegBuilder::file(
            (new ExifBuilder())->segment(
                [[0x8769, ExifBuilder::DIRECTORY, $skip > 3 ? [] : [$comment]]],
                [...($skip > 5 ? [] : [$description]), ...($skip > 4 ? [] : [$thumbnailComment])]
            ),
            JpegBuilder::photoshop(JpegBuilder::iptc(...$iptc)),
            $skip > 2 ? '' : JpegBuilder::xmp('<dc:title>xmp title</dc:title>')
        ));

        $this->assertSame($title, $meta->getTitle());
    }

    public function testLongTitlesAreCutAt80Characters(): void
    {
        $words = str_repeat('word ', 15);
        $title = static fn(string $last): string => JpegBuilder::file(
            JpegBuilder::photoshop(JpegBuilder::iptc([0x69, $words . $last]))
        );

        $this->assertSame($words . 'title', $this->meta($title('title'))->getTitle());
        $this->assertSame(trim($words) . '...', $this->meta($title('titles'))->getTitle());
    }

    public function testDateWithoutATime(): void
    {
        $meta = $this->meta(JpegBuilder::file((new ExifBuilder())->segment([
            [0x8769, ExifBuilder::DIRECTORY, [[0x9004, ExifBuilder::ASCII, '2001:02:03']]],
        ])));

        $this->assertSame('2001-02-03 00:00:00', $meta->getDateField('EarliestTimeStr'));
        $this->assertSame('ExifDateTimeDigitized', $meta->getDateField('EarliestTimeSource'));
    }

    public function testDatesOfTheExifFields(): void
    {
        $meta = $this->meta(JpegBuilder::file((new ExifBuilder())->segment([
            [0x0132, ExifBuilder::ASCII, "2001:02:03 04:05:06\0"],
            [0x0132, ExifBuilder::ASCII, 'short'],
            [0x0132, ExifBuilder::ASCII, "2003:02:03 04:05:06\0"],
            [0x8769, ExifBuilder::DIRECTORY, [
                [0x9003, ExifBuilder::ASCII, "2000:02:03 04:05:06\0"],
                [0x9004, ExifBuilder::ASCII, "2002:02:03 04:05:06\0"],
            ]],
        ])));
        touch($this->file, strtotime('2002-06-01'));
        clearstatcache();

        $dates = $meta->getDates();
        $this->assertIsArray($dates);
        $this->assertSame("2000:02:03 04:05:06\0", $dates['ExifDateTimeOriginal']);
        $this->assertSame("2002:02:03 04:05:06\0", $dates['ExifDateTimeDigitized']);
        $this->assertSame(strtotime('2002-06-01'), $dates['FileModified']);
        $this->assertSame(strtotime('2000-02-03 04:05:06'), $dates['EarliestTime']);
        $this->assertSame('ExifDateTimeOriginal', $dates['EarliestTimeSource']);
        $this->assertSame('2000-02-03 04:05:06', $dates['EarliestTimeStr']);
        $this->assertSame($dates['EarliestTime'], $dates['Time']);
        $this->assertSame('ExifDateTimeOriginal', $dates['TimeSource']);
        $this->assertSame('2000-02-03 04:05:06', $dates['TimeStr']);
        $this->assertSame(strtotime('2003-02-03 04:05:06'), $dates['LatestTime']);
        $this->assertSame('ExifDateTime', $dates['LatestTimeSource']);
        $this->assertSame('2003-02-03 04:05:06', $dates['LatestTimeStr']);
    }

    public function testIptcDateCanBeTheLatest(): void
    {
        $meta = $this->meta(JpegBuilder::file(JpegBuilder::photoshop(JpegBuilder::iptc([0x37, '20100203']))));
        touch($this->file, strtotime('2002-06-01'));
        clearstatcache();

        $dates = $meta->getDates();
        $this->assertIsArray($dates);
        $this->assertSame('2010-02-03 00:00:00', $dates['LatestTimeStr']);
        $this->assertSame('IPTCDateCreated', $dates['LatestTimeSource']);
        $this->assertSame('2002-06-01 00:00:00', $dates['EarliestTimeStr']);
        $this->assertSame('FileModified', $dates['EarliestTimeSource']);
    }

    public function testUnreadableDatesAreIgnored(): void
    {
        $meta = $this->meta(JpegBuilder::file(
            (new ExifBuilder())->segment([[0x0132, ExifBuilder::ASCII, "    :  :     :  :  \0"]]),
            JpegBuilder::photoshop(JpegBuilder::iptc([0x37, 'unknown']))
        ));
        touch($this->file, 1_000_000_000);
        clearstatcache();

        $dates = $meta->getDates();
        $this->assertIsArray($dates);
        $this->assertSame('unknown', $dates['IPTCDateCreated']);
        $this->assertSame(1_000_000_000, $dates['EarliestTime']);
        $this->assertSame(1_000_000_000, $dates['LatestTime']);
    }
}
