<?php

namespace dokuwiki\Ui\Media;

use dokuwiki\Input\Input;
use dokuwiki\Utf8\Sort;

/**
 * Tree of the media namespaces
 */
class NamespaceTree
{
    public function __construct(
        private readonly Input $input,
        private readonly string $mediaDir,
        private readonly ?string $page,
        private readonly ManagerUrl $url
    ) {
    }

    public static function fromRequest(): self
    {
        /** @var Input $INPUT */
        global $ID, $INPUT, $conf;

        return new self($INPUT, $conf['mediadir'], $ID, ManagerUrl::fromRequest());
    }

    /**
     * Build a tree outline of available media namespaces
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param string $ns
     */
    public function show($ns)
    {
        global $lang;

        // currently selected namespace
        $ns = cleanID($ns);
        if (empty($ns)) {
            $ns = (string)getNS($this->page);
        }

        $ns_dir = utf8_encodeFN(str_replace(':', '/', $ns));

        $data = [];
        search($data, $this->mediaDir, 'search_index', ['ns' => $ns_dir, 'nofiles' => true]);

        // wrap a list with the root level around the other namespaces
        array_unshift($data, ['level' => 0, 'id' => '', 'open' => 'true', 'label' => '[' . $lang['mediaroot'] . ']']);

        // insert the current ns into the hierarchy if it isn't already part of it
        $ns_parts = explode(':', $ns);
        $tmp_ns = '';
        $pos = 0;
        $insert = false;
        foreach ($ns_parts as $level => $part) {
            if ($tmp_ns) {
                $tmp_ns .= ':' . $part;
            } else {
                $tmp_ns = $part;
            }

            // find the namespace parts
            while (array_key_exists($pos, $data) && $data[$pos]['id'] != $tmp_ns) {
                if (
                    $pos >= count($data) ||
                    ($data[$pos]['level'] <= $level + 1 && Sort::strcmp($data[$pos]['id'], $tmp_ns) > 0)
                ) {
                    $insert = true;
                    break;
                }
                ++$pos;
            }
            // insert namespace in hierarchy; if not found in above loop, append it to the end
            if ($insert || $pos === count($data)) {
                array_splice($data, $pos, 0, [['level' => $level + 1, 'id' => $tmp_ns, 'open' => 'true']]);
            }
        }

        echo html_buildlist($data, 'idx', 'media_nstree_item', 'media_nstree_li');
    }

    /**
     * Userfunction for html_buildlist
     *
     * Prints a media namespace tree item
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param array $item
     * @return string html
     */
    public function getItem($item)
    {
        $pos   = strrpos($item['id'], ':');
        $label = substr($item['id'], $pos > 0 ? $pos + 1 : 0);
        if (empty($item['label'])) $item['label'] = $label;

        $ret  = '';
        if ($this->input->str('do') != 'media')
        $ret .= '<a href="' . DOKU_BASE . 'lib/exe/mediamanager.php?ns=' . idfilter($item['id']) . '" class="idx_dir">';
        else $ret .= '<a href="' . $this->url->get(['ns' => idfilter($item['id'], false), 'tab_files' => 'files'])
            . '" class="idx_dir">';
        $ret .= $item['label'];
        $ret .= '</a>';
        return $ret;
    }

    /**
     * Userfunction for html_buildlist
     *
     * Prints a media namespace tree item opener
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     * @param array $item
     * @return string html
     */
    public static function getListItem($item)
    {
        $class = 'media level' . $item['level'];
        if ($item['open']) {
            $class .= ' open';
            $img   = DOKU_BASE . 'lib/images/minus.gif';
            $alt   = '−';
        } else {
            $class .= ' closed';
            $img   = DOKU_BASE . 'lib/images/plus.gif';
            $alt   = '+';
        }
        // TODO: only deliver an image if it actually has a subtree...
        return '<li class="' . $class . '">' .
            '<img src="' . $img . '" alt="' . $alt . '" />';
    }
}
