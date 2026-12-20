<?php

namespace dokuwiki\test;

use PHPUnit\Framework\Attributes\DataProvider;
use dokuwiki\Info;

class InfoTest extends \DokuWikiTest
{

    /**
     * @see testParseVersionString
     */
    public static function provideVersions()
    {
        return [
            [
                'rc2010-10-07 "Lazy Sunday"',
                [
                    'type' => 'rc',
                    'date' => '2010-10-07',
                    'hotfix' => '',
                    'version' => '2010-10-07rc',
                    'codename' => 'Lazy Sunday',
                    'commit' => '',
                    'raw' => 'rc2010-10-07 "Lazy Sunday"',
                ],
            ],
            [
                '2017-02-19d "Frusterick Manners"',
                [
                    'type' => 'stable',
                    'date' => '2017-02-19',
                    'hotfix' => 'd',
                    'version' => '2017-02-19d',
                    'codename' => 'Frusterick Manners',
                    'commit' => '',
                    'raw' => '2017-02-19d "Frusterick Manners"',
                ],
            ],
            [
                '2017-02-19 "Frusterick Manners"',
                [
                    'type' => 'stable',
                    'date' => '2017-02-19',
                    'hotfix' => '',
                    'version' => '2017-02-19',
                    'codename' => 'Frusterick Manners',
                    'commit' => '',
                    'raw' => '2017-02-19 "Frusterick Manners"',
                ],
            ],
            [
                'dev2026-12-20 a1b2c3d',
                [
                    'type' => 'dev',
                    'date' => '2026-12-20',
                    'hotfix' => '',
                    'version' => '2026-12-20dev',
                    'codename' => '',
                    'commit' => 'a1b2c3d',
                    'raw' => 'dev2026-12-20 a1b2c3d',
                ],
            ],
        ];
    }

    #[DataProvider('provideVersions')]
    public function testParseVersionString($version, $expected)
    {
        $this->assertEquals($expected, Info::parseVersionString($version));
    }

}
