<?php

namespace dokuwiki\test\Link;

use dokuwiki\Link\LicenseImage;
use dokuwiki\Link\UrlBuilder;
use dokuwiki\Link\UserLink;
use dokuwiki\test\mock\AuthRecordingPlugin;
use dokuwiki\Text\DateFormat;
use DokuWikiTest;

/**
 * The classes for links and dates use the settings from their constructors, not the global ones
 */
class LinksTest extends DokuWikiTest
{
    public function testRewrittenUrls(): void
    {
        $url = new UrlBuilder(1, true, 'home', 'Y', '');

        $this->assertSame(DOKU_BASE . 'home', $url->getPageUrl());
        $this->assertSame(DOKU_BASE . 'ns/page?at=2023', $url->getPageUrl('ns:page', ['at' => 1_700_000_000]));
        $this->assertSame(DOKU_BASE . '_export/raw/ns/page', $url->getExportUrl('ns:page'));
        $this->assertSame(DOKU_BASE . '_media/ns/a.png', $url->getMediaUrl('ns:a.png'));
    }

    public function testUserLink(): void
    {
        global $auth; // the user is loaded from there
        $auth = new AuthRecordingPlugin();
        $userInfo = ['name' => 'Own Name'];

        $this->assertSame('Jane Doe', (new UserLink($auth, 'username', 'john', $userInfo))->get('jane'));
        $this->assertSame('jane', (new UserLink(null, 'username', 'john', $userInfo))->get('jane'));
        $this->assertSame('Own Name (john)', (new UserLink($auth, 'username', 'john', $userInfo))->get(null, true));
    }

    public function testLicenseImage(): void
    {
        $licenses = ['cc-own' => ['name' => 'Own', 'url' => '']];

        $this->assertSame(
            'lib/images/license/badge/cc.png',
            (new LicenseImage('cc-own', $licenses))->getPath('badge')
        );
        $this->assertSame('', (new LicenseImage('', $licenses))->getPath('badge'));
    }

    public function testDateFormat(): void
    {
        $format = new DateFormat('year %Y');

        $this->assertSame('year 2023', $format->format(1_700_000_000));
        $this->assertSame('11', $format->format(1_700_000_000, '%m'));
    }
}
