<?php

use dokuwiki\Extension\SyntaxPlugin;
use dokuwiki\Parsing\Handler;

/**
 * Placeholder for {{rss>https://example.com/feed}}: a message and the address of the feed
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
        return [explode(' ', substr($match, strlen('{{rss>'), -strlen('}}')))[0]];
    }

    /** @inheritdoc */
    public function render($format, Doku_Renderer $renderer, $data)
    {
        if (!$renderer instanceof Doku_Renderer_xhtml) {
            return false;
        }

        $renderer->doc .= '<p><em>' . hsc($this->getLang('missing')) . '</em> ';
        $renderer->externallink($data[0]);
        $renderer->doc .= '</p>' . DOKU_LF;
        return true;
    }
}
