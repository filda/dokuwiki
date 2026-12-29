<?php

namespace dokuwiki\Config;

/**
 * Where links use the first heading as their text
 */
class HeadingLinks
{
    /**
     * check if headings should be used as link text for the specified link type
     *
     * @author Chris Smith <chris@jalakai.co.uk>
     *
     * @param   string  $linktype   'content'|'navigation', content applies to links in wiki text
     *                                                      navigation applies to all other links
     * @return  boolean             true if headings should be used for $linktype, false otherwise
     */
    public static function isEnabled($linktype)
    {
        static $useHeading = null;
        if (defined('DOKU_UNITTEST')) $useHeading = null; // don't cache during unit tests

        if (is_null($useHeading)) {
            global $conf;

            if (!empty($conf['useheading'])) {
                switch ($conf['useheading']) {
                    case 'content':
                        $useHeading['content'] = true;
                        break;

                    case 'navigation':
                        $useHeading['navigation'] = true;
                        break;
                    default:
                        $useHeading['content'] = true;
                        $useHeading['navigation'] = true;
                }
            } else {
                $useHeading = [];
            }
        }

        return (!empty($useHeading[$linktype]));
    }
}
