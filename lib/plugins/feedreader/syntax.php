<?php

use dokuwiki\Extension\SyntaxPlugin;
use dokuwiki\Parsing\Handler;
use dokuwiki\plugin\feedreader\FeedParser;
use SimplePie\Author;

/**
 * Shows the items of a feed: {{rss>https://example.com/feed 5 author date 1h}}
 */
class syntax_plugin_feedreader extends SyntaxPlugin
{
    /** @inheritdoc */
    public function getType()
    {
        return 'substition';
    }

    /** @inheritdoc */
    public function getPType()
    {
        return 'block';
    }

    /** @inheritdoc */
    public function getSort()
    {
        return 310;
    }

    /** @inheritdoc */
    public function connectTo($mode)
    {
        $this->Lexer->addSpecialPattern('\{\{rss>[^\}]+\}\}', $mode, 'plugin_feedreader');
    }

    /** @inheritdoc */
    public function handle($match, $state, $pos, Handler $handler)
    {
        $link = preg_replace(['/^\{\{rss>/', '/\}\}$/'], '', $match);

        // get params
        [$link, $params] = sexplode(' ', $link, 2, '');

        $p = [];
        if (preg_match('/\b(\d+)\b/', $params, $m)) {
            $p['max'] = $m[1];
        } else {
            $p['max'] = 8;
        }
        $p['reverse'] = (preg_match('/rev/', $params));
        $p['author'] = (preg_match('/\b(by|author)/', $params));
        $p['date'] = (preg_match('/\b(date)/', $params));
        $p['details'] = (preg_match('/\b(desc|detail)/', $params));
        $p['nosort'] = (preg_match('/\b(nosort)\b/', $params));

        if (preg_match('/\b(\d+)([dhm])\b/', $params, $m)) {
            $period = ['d' => 86400, 'h' => 3600, 'm' => 60];
            $p['refresh'] = max(600, $m[1] * $period[$m[2]]);  // n * period in seconds, minimum 10 minutes
        } else {
            $p['refresh'] = 14400;   // default to 4 hours
        }

        return [$link, $p];
    }

    /** @inheritdoc */
    public function render($format, Doku_Renderer $renderer, $data)
    {
        [$url, $params] = $data;

        if ($renderer instanceof Doku_Renderer_metadata) {
            $this->renderMetadata($renderer, $url, $params);
        } elseif ($renderer instanceof Doku_Renderer_xhtml) {
            $this->renderXhtml($renderer, $url, $params);
        } else {
            // renderers of other formats may know what to do with a feed
            $renderer->rss($url, $params);
        }
        return true;
    }

    /**
     * @param array<string, int|string> $params
     */
    protected function renderMetadata(Doku_Renderer_metadata $renderer, string $url, array $params): void
    {
        $renderer->meta['relation']['haspart'][$url] = true;

        $renderer->meta['date']['valid']['age'] =
            isset($renderer->meta['date']['valid']['age']) ?
                min($renderer->meta['date']['valid']['age'], $params['refresh']) :
                $params['refresh'];
    }

    /**
     * @param array<string, int|string> $params
     */
    protected function renderXhtml(Doku_Renderer_xhtml $renderer, string $url, array $params): void
    {
        global $lang;
        global $conf;

        $feed = new FeedParser();
        $feed->set_feed_url($url);

        //disable warning while fetching
        if (!defined('DOKU_E_LEVEL')) {
            $elvl = error_reporting(E_ERROR);
        }
        $rc = $feed->init();
        if (isset($elvl)) {
            error_reporting($elvl);
        }

        if ($params['nosort']) $feed->enable_order_by_date(false);

        //decide on start and end
        if ($params['reverse']) {
            $mod = -1;
            $start = $feed->get_item_quantity() - 1;
            $end = $start - ($params['max']);
            $end = ($end < -1) ? -1 : $end;
        } else {
            $mod = 1;
            $start = 0;
            $end = $feed->get_item_quantity();
            $end = ($end > $params['max']) ? $params['max'] : $end;
        }

        $renderer->doc .= '<ul class="rss">';
        if ($rc) {
            for ($x = $start; $x != $end; $x += $mod) {
                $item = $feed->get_item($x);
                $renderer->doc .= '<li><div class="li">';

                $lnkurl = $item->get_permalink();
                $title = html_entity_decode($item->get_title(), ENT_QUOTES, 'UTF-8');

                // support feeds without links
                if ($lnkurl) {
                    $renderer->externallink($item->get_permalink(), $title);
                } else {
                    $renderer->doc .= ' ' . hsc($item->get_title());
                }
                if ($params['author']) {
                    $author = $item->get_author(0);
                    if ($author instanceof Author) {
                        $name = $author->get_name();
                        if (!$name) $name = $author->get_email();
                        if ($name) $renderer->doc .= ' ' . $lang['by'] . ' ' . hsc($name);
                    }
                }
                if ($params['date']) {
                    $renderer->doc .= ' (' . $item->get_local_date($conf['dformat']) . ')';
                }
                if ($params['details']) {
                    $desc = $item->get_description();
                    $desc = strip_tags($desc);
                    $desc = html_entity_decode($desc, ENT_QUOTES, 'UTF-8');
                    $renderer->doc .= '<div class="detail">';
                    $renderer->doc .= hsc($desc);
                    $renderer->doc .= '</div>';
                }

                $renderer->doc .= '</div></li>';
            }
        } else {
            $renderer->doc .= '<li><div class="li">';
            $renderer->doc .= '<em>' . $this->getLang('rssfailed') . '</em>';
            $renderer->externallink($url);
            if ($conf['allowdebug']) {
                $renderer->doc .= '<!--' . hsc($feed->error) . '-->';
            }
            $renderer->doc .= '</div></li>';
        }
        $renderer->doc .= '</ul>';
    }
}
