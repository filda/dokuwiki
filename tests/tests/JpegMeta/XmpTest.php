<?php

namespace dokuwiki\test\JpegMeta;

use dokuwiki\test\mock\ExifBuilder;
use dokuwiki\test\mock\JpegBuilder;
use PHPUnit\Framework\Attributes\DataProvider;

class XmpTest extends JpegMetaTestCase
{
    /**
     * @return array<string, array{string, mixed, string}>
     */
    public static function provideProperties(): array
    {
        return [
            'text' => ['A lake', 'A lake', 'A lake'],
            'empty' => ['', '', ''],
            'bag' => [
                '<rdf:Bag><rdf:li>one</rdf:li><rdf:li>two</rdf:li><rdf:li>three</rdf:li></rdf:Bag>',
                ['one', 'two', 'three'],
                'one, two, three',
            ],
            'sequence' => ['<rdf:Seq><rdf:li>one</rdf:li><rdf:li>two</rdf:li></rdf:Seq>', ['one', 'two'], 'one, two'],
            'first of the languages' => [
                '<rdf:Alt><rdf:li xml:lang="x-default">A lake</rdf:li><rdf:li xml:lang="cs">Jezero</rdf:li></rdf:Alt>',
                'A lake',
                'A lake',
            ],
            'structure' => [
                '<dc:city>Brno</dc:city><dc:country>CZ</dc:country>',
                ['dc:city' => 'Brno', 'dc:country' => 'CZ'],
                'Brno, CZ',
            ],
            'list of structures' => [
                '<rdf:Seq><rdf:li><dc:a>1</dc:a><dc:b>2</dc:b></rdf:li><rdf:li>3</rdf:li></rdf:Seq>',
                [['dc:a' => '1', 'dc:b' => '2'], '3'],
                '1, 2, 3',
            ],
        ];
    }

    #[DataProvider('provideProperties')]
    public function testReadsProperties(string $xml, mixed $value, string $text): void
    {
        $meta = $this->meta(JpegBuilder::file(JpegBuilder::xmp(
            '<dc:before>first</dc:before><dc:test>' . $xml . '</dc:test><dc:after>last</dc:after>'
        )));

        $this->assertSame($value, $meta->getXmpField('dc:test'));
        $this->assertSame($text, $meta->getField('XMP.dc:test'));
        $this->assertSame('first', $meta->getXmpField('dc:before'));
        $this->assertSame('last', $meta->getXmpField('dc:after'));
        $this->assertSame(['dc:before', 'dc:test', 'dc:after'], array_keys($meta->getRawInfo()['xmp']));
    }

    public function testSkipsTheWhitespaceBetweenTheTags(): void
    {
        $meta = $this->meta(JpegBuilder::file(JpegBuilder::xmp('
            <dc:subject>
                <rdf:Bag>
                    <rdf:li>one</rdf:li>
                    <rdf:li>two</rdf:li>
                </rdf:Bag>
            </dc:subject>
            <dc:title>
                <rdf:Alt>
                    <rdf:li xml:lang="x-default">A lake</rdf:li>
                </rdf:Alt>
            </dc:title>
        ')));

        $this->assertSame(['dc:subject' => ['one', 'two'], 'dc:title' => 'A lake'], $meta->getRawInfo()['xmp']);
    }

    public function testMissingProperty(): void
    {
        $meta = $this->meta(JpegBuilder::file(JpegBuilder::xmp('<dc:title>A lake</dc:title>')));

        $this->assertFalse($meta->getXmpField('dc:creator'));
        $this->assertSame('', $meta->getField('Xmp.dc:creator'));
    }

    public function testIsFoundBehindOtherSegments(): void
    {
        $meta = $this->meta(JpegBuilder::file(
            JpegBuilder::segment(JpegBuilder::APP1, 'short'),
            (new ExifBuilder())->segment([[0x010F, ExifBuilder::ASCII, 'a maker with a very long name']]),
            JpegBuilder::xmp('<dc:title>A lake</dc:title>'),
            JpegBuilder::xmp('<dc:title>Ignored</dc:title>')
        ));

        $this->assertSame('A lake', $meta->getXmpField('dc:title'));
        $this->assertSame('a maker with a very long name', $meta->getExifField('Make'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function provideUnusableSegments(): array
    {
        $signature = "http://ns.adobe.com/xap/1.0/\0";
        return [
            'only the signature' => [$signature],
            'broken XML' => [$signature . '<rdf:Description><dc:title>A lake</dc:title>'],
            'another signature' => ['http://ns.adobe.com/xmp/extension/<x><rdf:Description><dc:title>A</dc:title>'],
            'no description' => [$signature . '<x><dc:title>A lake</dc:title></x>'],
        ];
    }

    #[DataProvider('provideUnusableSegments')]
    public function testUnusableSegments(string $data): void
    {
        $meta = $this->meta(JpegBuilder::file(JpegBuilder::segment(JpegBuilder::APP1, $data)));

        $this->assertFalse($meta->getXmpField('dc:title'));
    }
}
