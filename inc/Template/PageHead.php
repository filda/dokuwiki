<?php

namespace dokuwiki\Template;

use dokuwiki\Extension\Event;
use dokuwiki\Input\Input;
use dokuwiki\StyleUtils;

/**
 * Collects the tags for the head of the page
 */
class PageHead
{
    /**
     * @param array<string, mixed>|null $info
     * @param array<string, mixed> $conf
     */
    public function __construct(
        private readonly ?string $page,
        private readonly mixed $revision,
        private readonly mixed $action,
        private readonly string $query,
        private readonly ?array $info,
        private readonly array $conf,
        private readonly string $user
    ) {
    }

    public static function fromRequest(): self
    {
        /** @var Input $INPUT */
        global $ID, $REV, $INFO, $ACT, $QUERY, $conf, $INPUT;

        return new self(
            $ID,
            $REV,
            $ACT,
            (string)$QUERY,
            $INFO,
            $conf,
            $INPUT->server->str('REMOTE_USER')
        );
    }

    /**
     * Print the correct HTML meta headers
     *
     * This has to go into the head section of your template.
     *
     * @param bool $alt Should feeds and alternative format links be added?
     * @return bool
     * @throws JsonException
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     * @triggers TPL_METAHEADER_OUTPUT
     */
    public function show($alt = true)
    {
        global $JSINFO;
        global $lang;
        global $updateVersion;

        // prepare the head array
        $head = [];

        // prepare seed for js and css
        $tseed = $updateVersion;
        $depends = getConfigFiles('main');
        $depends[] = DOKU_CONF . "tpl/" . $this->conf['template'] . "/style.ini";
        foreach ($depends as $f) $tseed .= @filemtime($f);
        $tseed = md5($tseed); // NOSONAR only part of an address

        // the usual stuff
        $head['meta'][] = ['name' => 'generator', 'content' => 'DokuWiki'];
        $head['link'][] = ['rel' => 'start', 'href' => DOKU_BASE];
        if (actionOK('index')) {
            $head['link'][] = [
                'rel' => 'contents',
                'href' => wl($this->page, 'do=index', false, '&'),
                'title' => $lang['btn_index']
            ];
        }

        if (actionOK('manifest')) {
            $head['link'][] = [
                'rel' => 'manifest',
                'href' => DOKU_BASE . 'lib/exe/manifest.php',
                'crossorigin' => 'use-credentials' // See issue #4322
            ];
        }

        $styleUtil = new StyleUtils();
        $styleIni = $styleUtil->cssStyleini();
        $replacements = $styleIni['replacements'];
        if (!empty($replacements['__theme_color__'])) {
            $head['meta'][] = [
                'name' => 'theme-color',
                'content' => $replacements['__theme_color__']
            ];
        }

        if ($alt) {
            if (actionOK('rss')) {
                $head['link'][] = [
                    'rel' => 'alternate',
                    'type' => 'application/rss+xml',
                    'title' => $lang['btn_recent'],
                    'href' => DOKU_BASE . 'feed.php'
                ];
            }
            if (($this->action == 'show' || $this->action == 'search') && $this->info['writable']) {
                $head['link'][] = [
                    'rel' => 'edit',
                    'title' => $lang['btn_edit'],
                    'href' => wl($this->page, 'do=edit', false, '&')
                ];
            }

            if (actionOK('rss') && $this->action == 'search') {
                $head['link'][] = [
                    'rel' => 'alternate',
                    'type' => 'application/rss+xml',
                    'title' => $lang['searchresult'],
                    'href' => DOKU_BASE . 'feed.php?mode=search&q=' . $this->query
                ];
            }

            if (actionOK('export_xhtml')) {
                $head['link'][] = [
                    'rel' => 'alternate',
                    'type' => 'text/html',
                    'title' => $lang['plainhtml'],
                    'href' => exportlink($this->page, 'xhtml', '', false, '&')
                ];
            }

            if (actionOK('export_raw')) {
                $head['link'][] = [
                    'rel' => 'alternate',
                    'type' => 'text/plain',
                    'title' => $lang['wikimarkup'],
                    'href' => exportlink($this->page, 'raw', '', false, '&')
                ];
            }
        }

        // setup robot tags appropriate for different modes
        if (($this->action == 'show' || $this->action == 'export_xhtml') && !$this->revision) {
            if ($this->info['exists']) {
                //delay indexing:
                if ((time() - $this->info['lastmod']) >= $this->conf['indexdelay'] && !isHiddenPage($this->page)) {
                    $head['meta'][] = ['name' => 'robots', 'content' => 'index,follow'];
                } else {
                    $head['meta'][] = ['name' => 'robots', 'content' => 'noindex,nofollow'];
                }
                $canonicalUrl = wl($this->page, '', true, '&');
                if ($this->page == $this->conf['start']) {
                    $canonicalUrl = DOKU_URL;
                }
                $head['link'][] = ['rel' => 'canonical', 'href' => $canonicalUrl];
            } else {
                $head['meta'][] = ['name' => 'robots', 'content' => 'noindex,follow'];
            }
        } elseif (defined('DOKU_MEDIADETAIL')) {
            $head['meta'][] = ['name' => 'robots', 'content' => 'index,follow'];
        } else {
            $head['meta'][] = ['name' => 'robots', 'content' => 'noindex,nofollow'];
        }

        // set metadata
        if ($this->action == 'show' || $this->action == 'export_xhtml') {
            // keywords (explicit or implicit)
            if (!empty($this->info['meta']['subject'])) {
                $head['meta'][] = ['name' => 'keywords', 'content' => implode(',', $this->info['meta']['subject'])];
            } else {
                $head['meta'][] = ['name' => 'keywords', 'content' => str_replace(':', ',', $this->page)];
            }
        }

        // load stylesheets
        $head['link'][] = [
            'rel' => 'stylesheet',
            'href' => DOKU_BASE . 'lib/exe/css.php?t=' . rawurlencode($this->conf['template']) . '&tseed=' . $tseed
        ];

        $script = "var NS='" . (isset($this->info) ? $this->info['namespace'] : '') . "';";
        if ($this->conf['useacl'] && $this->user) {
            $script .= "var SIG=" . toolbar_signature() . ";";
        }
        jsinfo();
        $script .= 'var JSINFO = ' . json_encode($JSINFO, JSON_THROW_ON_ERROR) . ';';
        $script .= '(function(H){H.className=H.className.replace(/\bno-js\b/,\'js\')})(document.documentElement);';
        $head['script'][] = ['_data' => $script];

        // load jquery
        $jquery = getCdnUrls();
        foreach ($jquery as $src) {
            $head['script'][] = [
                    '_data' => '',
                    'src' => $src
                ] + ($this->conf['defer_js'] ? ['defer' => 'defer'] : []);
        }

        // load our javascript dispatcher
        $head['script'][] = [
                '_data' => '',
                'src' => DOKU_BASE . 'lib/exe/js.php' . '?t=' . rawurlencode($this->conf['template'])
                    . '&tseed=' . $tseed
            ] + ($this->conf['defer_js'] ? ['defer' => 'defer'] : []);

        // trigger event here
        Event::createAndTrigger('TPL_METAHEADER_OUTPUT', $head, '_tpl_metaheaders_action', true);
        return true;
    }
}
