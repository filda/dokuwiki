<?php

namespace dokuwiki\Ui\Media;

use dokuwiki\Extension\Event;

/**
 * Lists the files of a namespace and the found files
 */
class FileList
{
    public function __construct(
        private readonly string $mediaDir,
        private readonly ManagerForms $forms,
        private readonly DisplaySettings $settings
    ) {
    }

    public static function fromRequest(): self
    {
        global $conf;

        return new self($conf['mediadir'], ManagerForms::fromRequest(), DisplaySettings::fromRequest());
    }

    /**
     * List all files in a given Media namespace
     *
     * @param string      $ns             namespace
     * @param null|int    $auth           permission level
     * @param string      $jump           id
     * @param bool        $fullscreenview
     * @param bool|string $sort           sorting order, false skips sorting
     */
    public function show($ns, $auth = null, $jump = '', $fullscreenview = false, $sort = false)
    {
        global $lang;
        $ns = cleanID($ns);

        // check auth our self if not given (needed for ajax calls)
        if (is_null($auth)) $auth = auth_quickaclcheck("$ns:*");

        if (!$fullscreenview) echo '<h1 id="media__ns">:' . hsc($ns) . '</h1>' . NL;

        if ($auth < AUTH_READ) {
            // FIXME: print permission warning here instead?
            echo '<div class="nothing">' . $lang['nothingfound'] . '</div>' . NL;
        } else {
            if (!$fullscreenview) {
                $this->forms->showUpload($ns, $auth);
                $this->forms->showSearch($ns);
            }

            $dir = utf8_encodeFN(str_replace(':', '/', $ns));
            $data = [];
            search(
                $data,
                $this->mediaDir,
                'search_mediafiles',
                ['showmsg' => true, 'depth' => 1],
                $dir,
                1,
                $sort
            );

            if ($data === []) {
                echo '<div class="nothing">' . $lang['nothingfound'] . '</div>' . NL;
            } else {
                if ($fullscreenview) {
                    echo '<ul class="' . $this->settings->getListType() . '">';
                }
                foreach ($data as $item) {
                    if (!$fullscreenview) {
                        //FIXME old call: media_printfile($item,$auth,$jump);
                        $display = new DisplayRow($item);
                        $display->scrollIntoView($jump == $item->getID());
                        $display->show();
                    } else {
                        //FIXME old call: media_printfile_thumbs($item,$auth,$jump);
                        echo '<li>';
                        $display = new DisplayTile($item);
                        $display->scrollIntoView($jump == $item->getID());
                        $display->show();
                        echo '</li>';
                    }
                }
                if ($fullscreenview) echo '</ul>' . NL;
            }
        }
    }

    /**
     * List all files found by the search request
     *
     * @author Tobias Sarnowski <sarnowski@cosmocode.de>
     * @author Andreas Gohr <gohr@cosmocode.de>
     * @author Kate Arzamastseva <pshns@ukr.net>
     * @triggers MEDIA_SEARCH
     *
     * @param string $query
     * @param string $ns
     * @param null|int $auth
     * @param bool $fullscreen
     * @param string $sort
     */
    public function search($query, $ns, $auth = null, $fullscreen = false, $sort = 'natural')
    {
        global $lang;

        $ns = cleanID($ns);
        $evdata = [
            'ns'    => $ns,
            'data'  => [],
            'query' => $query
        ];
        if (!blank($query)) {
            $evt = new Event('MEDIA_SEARCH', $evdata);
            if ($evt->advise_before()) {
                $dir = utf8_encodeFN(str_replace(':', '/', $evdata['ns']));
                $quoted = preg_quote($evdata['query'], '/');
                //apply globbing
                $quoted = str_replace(['\*', '\?'], ['.*', '.'], $quoted, $count);

                //if we use globbing file name must match entirely but may be preceded by arbitrary namespace
                if ($count > 0) $quoted = '^([^:]*:)*' . $quoted . '$';

                $pattern = '/' . $quoted . '/i';
                search(
                    $evdata['data'],
                    $this->mediaDir,
                    'search_mediafiles',
                    ['showmsg' => false, 'pattern' => $pattern],
                    $dir,
                    1,
                    $sort
                );
            }
            $evt->advise_after();
            unset($evt);
        }

        if (!$fullscreen) {
            echo '<h1 id="media__ns">' . sprintf($lang['searchmedia_in'], hsc($ns) . ':*') . '</h1>' . NL;
            $this->forms->showSearch($ns, $query);
        }

        if (!count($evdata['data'])) {
            echo '<div class="nothing">' . $lang['nothingfound'] . '</div>' . NL;
        } else {
            if ($fullscreen) {
                echo '<ul class="' . $this->settings->getListType() . '">';
            }
            foreach ($evdata['data'] as $item) {
                if (!$fullscreen) {
                    // FIXME old call: media_printfile($item,$item['perm'],'',true);
                    $display = new DisplayRow($item);
                    $display->relativeDisplay($ns);
                    $display->show();
                } else {
                    // FIXME old call: media_printfile_thumbs($item,$item['perm'],false,true);
                    $display = new DisplayTile($item);
                    $display->relativeDisplay($ns);
                    echo '<li>';
                    $display->show();
                    echo '</li>';
                }
            }
            if ($fullscreen) echo '</ul>' . NL;
        }
    }
}
