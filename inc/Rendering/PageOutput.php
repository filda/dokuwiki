<?php

namespace dokuwiki\Rendering;

use dokuwiki\Cache\CacheRenderer;
use dokuwiki\ChangeLog\PageChangeLog;
use dokuwiki\Extension\Event;

/**
 * Renders pages and the localized texts
 */
class PageOutput
{
    /**
     * Returns the parsed Wikitext in XHTML for the given id and revision.
     *
     * If $excuse is true an explanation is returned if the file
     * wasn't found
     *
     * @param string $id page id
     * @param string|int $rev revision timestamp or empty string
     * @param bool $excuse
     * @param string $date_at
     *
     * @return null|string
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    public static function getPage($id, $rev = '', $excuse = true, $date_at = '')
    {
        $file = wikiFN($id, $rev);
        $ret = '';

        //ensure $id is in global $ID (needed for parsing)
        global $ID;
        $keep = $ID;
        $ID = $id;

        if ($rev || $date_at) {
            if (file_exists($file)) {
                //no caching on old revisions
                $ret = InstructionRenderer::render('xhtml', InstructionParser::parse(io_readWikiPage($file, $id, $rev)), $info, $date_at);
            } elseif ($excuse) {
                $ret = self::getLocale('norev');
            }
        } elseif (file_exists($file)) {
            $ret = self::getFile($file, 'xhtml', $id);
        } elseif ($excuse) {
            //check if the page once existed
            $changelog = new PageChangeLog($id);
            if ($changelog->hasRevisions()) {
                $ret = self::getLocale('onceexisted');
            } else {
                $ret = self::getLocale('newpage');
            }
        }

        //restore ID (just in case)
        $ID = $keep;

        return $ret;
    }

    /**
     * Returns the specified local text in parsed format
     *
     * @param string $id page id
     * @return null|string
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    public static function getLocale($id)
    {
        //fetch parsed locale
        $data = ['id' => $id, 'html' => ''];

        $event = new Event('PARSER_LOCALE_XHTML', $data);
        if ($event->advise_before()) {
            // locale files are core assets authored in DokuWiki syntax; render
            // them as 'dw' regardless of the configured wiki syntax preference
            $data['html'] = self::getFile(localeFN($data['id']), 'xhtml', '', 'dw');
        }
        $event->advise_after();

        return $data['html'];
    }

    /**
     * Returns the given file parsed into the requested output format
     *
     * @param string $file filename, path to file
     * @param string $format
     * @param string $id page id
     * @param string|null $syntax syntax flavour to parse under; null uses the
     *     configured $conf['syntax']. When passed explicitly it also enters the
     *     cache key so the same file rendered under two syntaxes never collides.
     *     See p_get_instructions().
     * @return null|string
     * @author Andreas Gohr <andi@splitbrain.org>
     * @author Chris Smith <chris@jalakai.co.uk>
     *
     */
    public static function getFile($file, $format = 'xhtml', $id = '', $syntax = null)
    {
        global $conf;

        $cache = new CacheRenderer($id, $file, $format, $syntax);
        if ($cache->useCache()) {
            $parsed = $cache->retrieveCache(false);
            if ($conf['allowdebug'] && $format == 'xhtml') {
                $parsed .= "\n<!-- cachefile {$cache->cache} used -->\n";
            }
        } else {
            $parsed = InstructionRenderer::render($format, InstructionCache::get($file, false, $id, $syntax), $info);

            if (!empty($info['cache']) && $cache->storeCache($parsed)) { // storeCache() attempts to save cachefile
                if ($conf['allowdebug'] && $format == 'xhtml') {
                    $parsed .= "\n<!-- no cachefile used, but created {$cache->cache} -->\n";
                }
            } else {
                $cache->removeCache(); //try to delete cachefile
                if ($conf['allowdebug'] && $format == 'xhtml') {
                    $parsed .= "\n<!-- no cachefile used, caching forbidden -->\n";
                }
            }
        }

        return $parsed;
    }
}
