<?php

namespace dokuwiki\test\Metadata;

use dokuwiki\Metadata\MetadataStore;
use DokuWikiTest;

class MetadataStoreTest extends DokuWikiTest
{
    private const EMPTY = ['current' => [], 'persistent' => []];

    public function testSaveAndRead(): void
    {
        $meta = ['current' => ['title' => 'Title'], 'persistent' => ['a' => 1]];
        $store = new MetadataStore();

        $this->assertSame(self::EMPTY, $store->read('store:page'));
        $this->assertTrue($store->save('store:page', $meta));
        $this->assertSame($meta, $store->read('store:page'));
    }

    public function testDamagedFileIsEmptyMetadata(): void
    {
        io_saveFile(metaFN('store:damaged', '.meta'), serialize(null));

        $this->assertSame(self::EMPTY, (new MetadataStore())->read('store:damaged'));
    }
}
