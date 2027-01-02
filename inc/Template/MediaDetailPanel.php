<?php

namespace dokuwiki\Template;

use dokuwiki\Input\Input;

/**
 * Selected file in the full screen media manager
 */
class MediaDetailPanel
{
    public function __construct(
        private readonly bool $withRevisions,
        private readonly bool $deleted,
        private readonly Input $input
    ) {
    }

    public static function fromRequest(): self
    {
        /** @var Input $INPUT */
        global $conf, $DEL, $INPUT;

        return new self((bool)$conf['mediarevisions'], (bool)$DEL, $INPUT);
    }

    /**
     * Prints the third column in full-screen media manager
     * Depending on the opened tab this may be details of the
     * selected file, the meta editing dialog or
     * list of file revisions
     *
     * @param string $image
     * @param boolean $rev
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     */
    public function show($image, $rev)
    {
        global $lang;

        $removed = (
            !file_exists(mediaFN($image)) &&
            file_exists(mediaMetaFN($image, '.changes')) &&
            $this->withRevisions
        );
        if (!$image || (!file_exists(mediaFN($image)) && !$removed) || $this->deleted) return;
        if ($rev && !file_exists(mediaFN($image, $rev))) $rev = false;
        $ns = getNS($image);
        $do = $this->input->str('mediado');

        $opened_tab = $this->input->str('tab_details');

        $tab_array = ['view'];
        [, $mime] = mimetype($image);
        if ($mime == 'image/jpeg') {
            $tab_array[] = 'edit';
        }
        if ($this->withRevisions) {
            $tab_array[] = 'history';
        }

        if (!$opened_tab || !in_array($opened_tab, $tab_array)) $opened_tab = 'view';
        if ($this->input->bool('edit')) $opened_tab = 'edit';
        if ($do == 'restore') $opened_tab = 'view';

        media_tabs_details($image, $opened_tab);

        echo '<div class="panelHeader"><h3>';
        [$ext] = mimetype($image, false);
        $class = preg_replace('/[^_\-a-z0-9]+/i', '_', $ext);
        $class = 'select mediafile mf_' . $class;

        $attributes = $rev ? ['rev' => $rev] : [];
        $tabTitle = sprintf(
            '<strong><a href="%s" class="%s" title="%s">%s</a></strong>',
            ml($image, $attributes),
            $class,
            $lang['mediaview'],
            $image
        );
        if ($opened_tab === 'view' && $rev) {
            printf($lang['media_viewold'], $tabTitle, dformat($rev));
        } else {
            printf($lang['media_' . $opened_tab], $tabTitle);
        }

        echo '</h3></div>' . NL;

        echo '<div class="panelContent">' . NL;

        if ($opened_tab == 'view') {
            media_tab_view($image, $ns, null, $rev);
        } elseif ($opened_tab == 'edit' && !$removed) {
            media_tab_edit($image, $ns);
        } elseif ($opened_tab == 'history' && $this->withRevisions) {
            media_tab_history($image, $ns);
        }

        echo '</div>' . NL;
    }
}
