<?php

namespace dokuwiki\Template;

use dokuwiki\Input\Input;

/**
 * Files of a namespace in the full screen media manager
 */
class MediaFilePanel
{
    public function __construct(
        private readonly string $namespace,
        private readonly ?int $permission,
        private readonly string $jumpTo,
        private readonly Input $input
    ) {
    }

    public static function fromRequest(): self
    {
        /** @var Input $INPUT */
        global $NS, $AUTH, $JUMPTO, $INPUT;

        return new self((string)$NS, $AUTH, (string)$JUMPTO, $INPUT);
    }

    /**
     * Prints the central column in full-screen media manager
     * Depending on the opened tab this may be a list of
     * files in a namespace, upload form or search form
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     */
    public function show()
    {
        global $lang;

        $opened_tab = $this->input->str('tab_files');
        if (!$opened_tab || !in_array($opened_tab, ['files', 'upload', 'search'])) $opened_tab = 'files';
        if ($this->input->str('mediado') == 'update') $opened_tab = 'upload';

        echo '<h2 class="a11y">' . $lang['mediaselect'] . '</h2>' . NL;

        media_tabs_files($opened_tab);

        echo '<div class="panelHeader">' . NL;
        echo '<h3>';
        $tabTitle = $this->namespace ?: '[' . $lang['mediaroot'] . ']';
        printf($lang['media_' . $opened_tab], '<strong>' . hsc($tabTitle) . '</strong>');
        echo '</h3>' . NL;
        if ($opened_tab === 'search' || $opened_tab === 'files') {
            media_tab_files_options();
        }
        echo '</div>' . NL;

        echo '<div class="panelContent">' . NL;
        if ($opened_tab == 'files') {
            media_tab_files($this->namespace, $this->permission, $this->jumpTo);
        } elseif ($opened_tab == 'upload') {
            media_tab_upload($this->namespace, $this->permission, $this->jumpTo);
        } elseif ($opened_tab == 'search') {
            media_tab_search($this->namespace, $this->permission);
        }
        echo '</div>' . NL;
    }
}
