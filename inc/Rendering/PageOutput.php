<?php

namespace dokuwiki\Rendering;

use dokuwiki\Cache\CacheRenderer;
use dokuwiki\ChangeLog\PageChangeLog;
use dokuwiki\Extension\Event;

/**
 * Renders pages and the localized texts
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 * @author Chris Smith <chris@jalakai.co.uk>
 */
class PageOutput
{
    /**
     * @param bool $showCacheFile Add a comment with the name of the cache file to the XHTML
     */
    public function __construct(private readonly bool $showCacheFile = false)
    {
    }

    public static function fromConfig(): self
    {
        global $conf;

        return new self((bool)$conf['allowdebug']);
    }

    /**
     * @param string     $id     Page ID
     * @param int|string $rev    Revision timestamp or empty string
     * @param bool       $excuse Return an explanation if the page does not exist
     * @param int|string $dateAt Link to the revisions valid at this time
     */
    public function getPage(
        string $id,
        int|string $rev = '',
        bool $excuse = true,
        int|string $dateAt = ''
    ): ?string {
        // needed for parsing
        global $ID;
        $keep = $ID;
        $ID = $id;

        try {
            $file = wikiFN($id, $rev);
            if (!file_exists($file)) {
                return $excuse ? $this->getExcuse($id, $rev || $dateAt) : '';
            }
            if ($rev || $dateAt) {
                // no caching on old revisions
                return p_render('xhtml', p_get_instructions(io_readWikiPage($file, $id, $rev)), $info, (string)$dateAt);
            }
            return $this->getFile($file, 'xhtml', $id);
        } finally {
            $ID = $keep;
        }
    }

    /**
     * @param string $id Name of the localized text
     */
    public function getLocale(string $id): ?string
    {
        $data = ['id' => $id, 'html' => ''];

        $event = new Event('PARSER_LOCALE_XHTML', $data);
        /** @var array{id: string, html: string|null} $data changed by the event handlers */
        if ($event->advise_before()) {
            // the texts are written in DokuWiki syntax, the configured syntax is for the pages
            $data['html'] = $this->getFile(localeFN($data['id']), 'xhtml', '', 'dw');
        }
        $event->advise_after();

        return $data['html'];
    }

    /**
     * @param string      $file   File name
     * @param string      $format Output format
     * @param string      $id     Page ID
     * @param string|null $syntax Syntax flavour to parse under, null for the configured one
     */
    public function getFile(string $file, string $format = 'xhtml', string $id = '', ?string $syntax = null): ?string
    {
        $cache = new CacheRenderer($id, $file, $format, $syntax);
        if ($cache->useCache()) {
            $output = $cache->retrieveCache(false);
            $comment = "cachefile {$cache->cache} used";
        } else {
            $output = p_render($format, p_cached_instructions($file, false, $id, $syntax), $info);
            if (!empty($info['cache']) && $cache->storeCache((string)$output)) {
                $comment = "no cachefile used, but created {$cache->cache}";
            } else {
                $cache->removeCache();
                $comment = 'no cachefile used, caching forbidden';
            }
        }

        return $this->showCacheFile && $format === 'xhtml' ? $output . "\n<!-- $comment -->\n" : $output;
    }

    private function getExcuse(string $id, bool $isOldRevision): ?string
    {
        if ($isOldRevision) {
            return $this->getLocale('norev');
        }
        return $this->getLocale((new PageChangeLog($id))->hasRevisions() ? 'onceexisted' : 'newpage');
    }
}
