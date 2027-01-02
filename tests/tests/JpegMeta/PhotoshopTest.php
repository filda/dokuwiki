<?php

namespace dokuwiki\test\JpegMeta;

use dokuwiki\test\mock\JpegBuilder;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * IPTC data and the other resources of Photoshop
 */
class PhotoshopTest extends JpegMetaTestCase
{
    private const IPTC = [
        'ObjectName' => 0x05,
        'CopyrightFlag' => 0x0A,
        'Category' => 0x0F,
        'SuplementalCategories' => 0x14,
        'Keywords' => 0x19,
        'SpecialInstructions' => 0x28,
        'DateCreated' => 0x37,
        'Byline' => 0x50,
        'BylineTitle' => 0x55,
        'City' => 0x5A,
        'Sublocation' => 0x5C,
        'ProvinceState' => 0x5F,
        'CountryName' => 0x65,
        'OriginalTransmissionReference' => 0x67,
        'Headline' => 0x69,
        'Credit' => 0x6E,
        'Source' => 0x73,
        'CopyrightNotice' => 0x74,
        'Caption' => 0x78,
        'CaptionWriter' => 0x7A,
        'IPTC_0x7f' => 0x7F,
    ];

    public function testReadsEveryIptcField(): void
    {
        $meta = $this->meta($this->jpegWithEveryIptcField());

        foreach (array_keys(self::IPTC) as $name) {
            $this->assertSame("The $name", $meta->getIPTCField($name));
        }
        $this->assertFalse($meta->getIPTCField('Nothing'));
    }

    public function testSavingWithoutChangesKeepsTheFile(): void
    {
        $jpeg = $this->jpegWithEveryIptcField();

        $this->assertSavedAs($jpeg, $this->meta($jpeg));
    }

    private function jpegWithEveryIptcField(): string
    {
        $datasets = [];
        foreach (self::IPTC as $name => $number) {
            $datasets[] = [$number, "The $name"];
        }
        return JpegBuilder::file(JpegBuilder::photoshop(
            JpegBuilder::resource(0x03ED, 'resolution', 'Odd'),
            JpegBuilder::iptc(...$datasets),
            JpegBuilder::resource(0x040B, 'https://example.com/', 'Even'),
            JpegBuilder::resource(0x0409, 'odd')
        ));
    }

    public function testRepeatedIptcFieldsAreLists(): void
    {
        $jpeg = JpegBuilder::file(JpegBuilder::photoshop(
            JpegBuilder::iptc([0x19, 'lake'], [0x19, 'water'], [0x19, 'summer'], [0x69, 'H'])
        ));
        $meta = $this->meta($jpeg);

        $this->assertSame('H', $meta->getIPTCField('Headline'));
        $this->assertSame(['lake', 'water', 'summer'], $meta->getIPTCField('Keywords'));
        $this->assertSame('lake, water, summer', $meta->getField('Iptc.Keywords'));
        $this->assertSavedAs($jpeg, $meta);
    }

    public function testLongIptcValues(): void
    {
        $jpeg = JpegBuilder::file(JpegBuilder::photoshop(JpegBuilder::iptc([0x78, str_repeat('long ', 100)])));
        $meta = $this->meta($jpeg);

        $this->assertSame(500, strlen((string)$meta->getIPTCField('Caption')));
        $this->assertSavedAs($jpeg, $meta);
    }

    public function testChangesIptcFields(): void
    {
        $meta = $this->meta(JpegBuilder::file(
            JpegBuilder::photoshop(JpegBuilder::iptc([0x69, 'Old'], [0x78, 'Caption'], [0x50, 'Author'])),
            JpegBuilder::frame(2, 1)
        ));
        $this->assertSame('Old', $meta->getField('IPTC.Headline'));

        $this->assertTrue($meta->setField('IPTC.Headline', 'New'));
        $this->assertTrue($meta->deleteField('Iptc.Caption'));
        $this->assertTrue($meta->deleteField('Iptc.Nothing'));
        $this->assertTrue($meta->setIPTCField('IPTC_0x1a', 'unknown field'));
        $this->assertTrue($meta->setIPTCField('Nonsense', 'not saved'));
        $this->assertFalse($meta->getIPTCField('Caption'));
        $this->assertSavedAs(JpegBuilder::file(
            JpegBuilder::photoshop(JpegBuilder::iptc([0x69, 'New'], [0x50, 'Author'], [0x1A, 'unknown field'])),
            JpegBuilder::frame(2, 1)
        ), $meta);
    }

    public function testChangesFieldsWithoutReadingFirst(): void
    {
        $jpeg = JpegBuilder::file(JpegBuilder::photoshop(
            JpegBuilder::iptc([0x69, 'Headline'], [0x50, 'Author']),
            JpegBuilder::resource(0x040B, 'https://example.com/'),
            JpegBuilder::resource(0x040A, "\1")
        ));

        $meta = $this->meta($jpeg);
        $this->assertTrue($meta->deleteIPTCField('Headline'));
        $this->assertFalse($meta->getIPTCField('Headline'));
        $this->assertSame('Author', $meta->getIPTCField('Byline'));

        $meta = $this->meta($jpeg);
        $this->assertTrue($meta->setIPTCField('Headline', 'New'));
        $this->assertSame('New', $meta->getIPTCField('Headline'));
        $this->assertSame('Author', $meta->getIPTCField('Byline'));

        $meta = $this->meta($jpeg);
        $this->assertTrue($meta->deleteAdobeField('ImageURL'));
        $this->assertFalse($meta->getAdobeField('ImageURL'));
        $this->assertSame('Author', $meta->getIPTCField('Byline'));

        $meta = $this->meta($jpeg);
        $this->assertTrue($meta->setAdobeField('ImageURL', 'https://example.org/'));
        $this->assertSame('https://example.org/', $meta->getAdobeField('ImageURL'));
        $this->assertSame(1, $meta->getAdobeField('CopyrightFlag'));
        $this->assertSame('Author', $meta->getIPTCField('Byline'));
    }

    public function testFilesWithoutPhotoshopData(): void
    {
        $meta = $this->meta(JpegBuilder::file(JpegBuilder::segment(JpegBuilder::APP13, 'something else')));

        $this->assertFalse($meta->getAdobeField('ImageURL'));
        $this->assertFalse($meta->getIPTCField('Headline'));
        $this->assertTrue($meta->deleteIPTCField('Headline'));
        $this->assertTrue($meta->deleteAdobeField('ImageURL'));
        $this->assertTrue($meta->setIPTCField('Headline', 'New'));
        $this->assertTrue($meta->setAdobeField('ImageURL', 'https://example.com/'));
        $this->assertSame('New', $meta->getIPTCField('Headline'));
        $this->assertSame('https://example.com/', $meta->getAdobeField('ImageURL'));
    }

    public function testIsFoundBehindOtherSegments(): void
    {
        $meta = $this->meta(JpegBuilder::file(
            JpegBuilder::segment(JpegBuilder::APP13, 'short'),
            JpegBuilder::segment(JpegBuilder::APP13, 'Something 3.0 that is long enough'),
            JpegBuilder::photoshop(JpegBuilder::iptc([0x69, 'Headline'])),
            JpegBuilder::photoshop(JpegBuilder::iptc([0x69, 'Ignored']))
        ));

        $this->assertSame('Headline', $meta->getIPTCField('Headline'));
    }

    public function testReadsTheKnownResources(): void
    {
        $meta = $this->meta(JpegBuilder::file(JpegBuilder::photoshop(
            JpegBuilder::resource(0x040A, "\1"),
            JpegBuilder::resource(0x040B, 'https://example.com/a'),
            JpegBuilder::resource(0x03ED, 'resolution', 'Name'),
            JpegBuilder::iptc([0x69, 'Headline'])
        )));

        $this->assertSame(1, $meta->getAdobeField('CopyrightFlag'));
        $this->assertSame('https://example.com/a', $meta->getAdobeField('ImageURL'));
        $this->assertFalse($meta->getAdobeField('ThumbnailData'));
        $this->assertSame([
            '8BIM_0x040a' => ['type' => 0x040A, 'header' => '', 'data' => "\1"],
            '8BIM_0x040b' => ['type' => 0x040B, 'header' => '', 'data' => 'https://example.com/a'],
            '8BIM_0x03ed' => ['type' => 0x03ED, 'header' => 'Name', 'data' => 'resolution'],
            '8BIM_0x0404' => ['type' => 0x0404, 'header' => 'Caption', 'data' => "\x1C\x02\x69\0\x08Headline"],
        ], $meta->getAdobeField('raw'));
    }

    public function testThumbnail(): void
    {
        $jpeg = JpegBuilder::file(JpegBuilder::photoshop(
            JpegBuilder::resource(0x040C, pack('NNN', 1, 160, 120) . str_repeat('.', 16) . 'the thumbnail'),
            JpegBuilder::iptc([0x69, 'Headline'])
        ));
        $meta = $this->meta($jpeg);

        $this->assertNotFalse($meta->hasThumbnail('adobe'));
        $this->assertFalse($meta->hasThumbnail('exif'));
        $this->assertSame(160, $meta->getAdobeField('ThumbnailWidth'));
        $this->assertSame(120, $meta->getAdobeField('ThumbnailHeight'));
        $this->assertSame('the thumbnail', $meta->getAdobeField('ThumbnailData'));
        $this->assertSame('Headline', $meta->getIPTCField('Headline'));
        $this->expectOutputString('the thumbnailthe thumbnail');
        $this->assertTrue($this->meta($jpeg)->sendThumbnail());
        $this->assertTrue($this->meta($jpeg)->sendThumbnail('adobe'));
    }

    public function testThumbnailInAnotherFormatIsIgnored(): void
    {
        $meta = $this->meta(JpegBuilder::file(JpegBuilder::photoshop(
            JpegBuilder::resource(0x040C, pack('NNN', 0, 160, 120) . str_repeat('.', 16) . 'the thumbnail'),
            JpegBuilder::iptc([0x69, 'Headline'])
        )));

        $this->assertFalse($meta->hasThumbnail('adobe'));
        $this->assertFalse($meta->sendThumbnail());
        $this->assertSame('Headline', $meta->getIPTCField('Headline'));
    }

    public function testUnknownResourceSignatureEndsTheData(): void
    {
        $meta = $this->meta(JpegBuilder::file(JpegBuilder::photoshop(
            JpegBuilder::resource(0x040A, "\1"),
            'XXXX',
            JpegBuilder::iptc([0x69, 'Headline'])
        )));

        $this->assertSame(1, $meta->getAdobeField('CopyrightFlag'));
        $this->assertFalse($meta->getIPTCField('Headline'));
    }

    public function testUnknownDataEndsTheIptcFields(): void
    {
        $meta = $this->meta(JpegBuilder::file(JpegBuilder::photoshop(
            JpegBuilder::resource(0x0404, "\x1C\x02\x69\0\1H\x1C\x03\x50\0\1A"),
            JpegBuilder::resource(0x040A, "\1")
        )));

        $this->assertSame('H', $meta->getIPTCField('Headline'));
        $this->assertFalse($meta->getIPTCField('Byline'));
        $this->assertSame(1, $meta->getAdobeField('CopyrightFlag'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function provideDamagedData(): array
    {
        return [
            'cut signature' => ['8BI', 'Got 3 instead of 4 bytes at offset 14.'],
            'no type' => ['8BIM', 'Requested short at 18.'],
            'no name' => ["8BIM\4\4", 'Requested byte at 20.'],
            'no length' => ["8BIM\4\x0B\0\0", 'Requested long at 22.'],
            'cut value' => ["8BIM\4\x0B\0\0\0\0\0\x09short", 'Got 5 instead of 9 bytes at offset 26.'],
            'cut IPTC value' => [
                "8BIM\4\4\0\0\0\0\0\x20\x1C\2\x69\0\x09short",
                'Got 5 instead of 9 bytes at offset 31.',
            ],
        ];
    }

    #[DataProvider('provideDamagedData')]
    public function testDamagedDataIsLogged(string $data, string $message): void
    {
        $meta = $this->meta(JpegBuilder::file(JpegBuilder::photoshop($data)));

        $this->assertLogs($message, fn() => $this->assertFalse($meta->getIPTCField('Headline')));
        $this->assertFalse($meta->getAdobeField('ImageURL'));
        $this->assertFalse($meta->getAdobeField('raw'));
    }
}
