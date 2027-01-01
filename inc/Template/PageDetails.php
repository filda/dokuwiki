<?php

namespace dokuwiki\Template;

use dokuwiki\Input\Input;

/**
 * User, file and last change of the page
 */
class PageDetails
{
    /**
     * @param array<string, mixed>|null $info
     */
    public function __construct(
        private readonly string $page,
        private readonly ?array $info,
        private readonly bool $fullPath,
        private readonly string $oldDir,
        private readonly string $dataDir,
        private readonly string $user
    ) {
    }

    public static function fromRequest(): self
    {
        /** @var Input $INPUT */
        global $conf, $INFO, $ID, $INPUT;

        return new self(
            (string)$ID,
            $INFO,
            (bool)$conf['fullpath'],
            $conf['olddir'],
            $conf['datadir'],
            $INPUT->server->str('REMOTE_USER')
        );
    }

    /**
     * Print info if the user is logged in
     * and show full name in that case
     *
     * Could be enhanced with a profile link in future?
     *
     * @return bool
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function showUser()
    {
        global $lang;

        if ($this->user) {
            echo $lang['loggedinas'] . ' ' . userlink();
            return true;
        }
        return false;
    }

    /**
     * Print some info about the current page
     *
     * @param bool $ret return content instead of printing it
     * @return bool|string
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function show($ret = false)
    {
        global $lang;

        // return if we are not allowed to view the page
        if (!auth_quickaclcheck($this->page)) {
            return false;
        }

        // prepare date and path
        $fn = $this->info['filepath'];
        if (!$this->fullPath) {
            if ($this->info['rev']) {
                $fn = str_replace($this->oldDir . '/', '', $fn);
            } else {
                $fn = str_replace($this->dataDir . '/', '', $fn);
            }
        }
        $fn = utf8_decodeFN($fn);
        $dateLocal = dformat($this->info['lastmod']);
        $dateIso = date(DATE_ISO8601, $this->info['lastmod']);

        // print it
        if ($this->info['exists']) {
            $out = '<bdi>' . $fn . '</bdi>';
            $out .= ' · ';
            $out .= $lang['lastmod'];
            $out .= ' ';
            $out .= '<time datetime="' . $dateIso . '">' . $dateLocal . '</time>';
            if ($this->info['editor']) {
                $out .= ' ' . $lang['by'] . ' ';
                $out .= '<bdi>' . editorinfo($this->info['editor']) . '</bdi>';
            } else {
                $out .= ' (' . $lang['external_edit'] . ')';
            }
            if ($this->info['locked']) {
                $out .= ' · ';
                $out .= $lang['lockedby'];
                $out .= ' ';
                $out .= '<bdi>' . editorinfo($this->info['locked']) . '</bdi>';
            }
            if ($ret) {
                return $out;
            }
            echo $out;
            return true;
        }
        return false;
    }

    /**
     * This function inserts a small gif which in reality is the indexer function.
     *
     * Should be called somewhere at the very end of the main.php template
     *
     * @return bool
     */
    public function showTaskRunner()
    {
        $p = [];
        $p['src'] = DOKU_BASE . 'lib/exe/taskrunner.php?id=' . rawurlencode($this->page) .
            '&' . time();
        $p['width'] = 2; //no more 1x1 px image because we live in times of ad blockers...
        $p['height'] = 1;
        $p['alt'] = '';
        $att = buildAttributes($p);
        echo "<img $att />";
        return true;
    }
}
