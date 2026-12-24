<?php

namespace dokuwiki\plugin\xmlsitemap\test;

use dokuwiki\plugin\xmlsitemap\Item;
use DokuWikiTest;
use PHPUnit\Framework\Attributes\Group;

/**
 * A single URL entry of the sitemap
 */
#[Group('plugin_xmlsitemap')]
#[Group('plugins')]
#[Group('bundled_plugins')]
class ItemTest extends DokuWikiTest
{
    public function testXmlWithRequiredFieldsOnly(): void
    {
        $item = new Item('https://example.com/doku.php?id=a&b=c', 1700000000);

        $this->assertSame(
            '  <url>' . NL .
            '    <loc>https://example.com/doku.php?id=a&amp;b=c</loc>' . NL .
            '    <lastmod>' . date_iso8601(1700000000) . '</lastmod>' . NL .
            '  </url>' . NL,
            $item->toXML()
        );
    }

    public function testXmlWithAllFields(): void
    {
        $item = new Item('https://example.com/', 1700000000, 'weekly', '0.5<');

        $this->assertSame(
            '  <url>' . NL .
            '    <loc>https://example.com/</loc>' . NL .
            '    <lastmod>' . date_iso8601(1700000000) . '</lastmod>' . NL .
            '    <changefreq>weekly</changefreq>' . NL .
            '    <priority>0.5&lt;</priority>' . NL .
            '  </url>' . NL,
            $item->toXML()
        );
    }

    public function testXmlWithPriorityOnly(): void
    {
        $xml = (new Item('https://example.com/', 1700000000, null, 0.8))->toXML();

        $this->assertStringContainsString('    <priority>0.8</priority>' . NL, $xml);
        $this->assertStringNotContainsString('changefreq', $xml);
    }

    public function testCreateFromId(): void
    {
        saveWikiText('sitemap:item', 'text', 'create');
        touch(wikiFN('sitemap:item'), 1700000000);
        clearstatcache();

        // ids from the index may carry whitespace
        $item = Item::createFromID(" sitemap:item\n", 'daily', '1.0');

        $this->assertInstanceOf(Item::class, $item);
        $this->assertSame(wl('sitemap:item', '', true), $item->url);
        $this->assertSame(1700000000, $item->lastmod);
        $this->assertSame('daily', $item->changefreq);
        $this->assertSame('1.0', $item->priority);
    }

    public function testCreateFromIdOfMissingPage(): void
    {
        $this->assertNull(Item::createFromID('sitemap:nonexisting'));
    }
}
