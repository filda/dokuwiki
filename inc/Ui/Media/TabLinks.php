<?php

namespace dokuwiki\Ui\Media;

/**
 * Links to the tabs of the media manager
 */
class TabLinks
{
    /**
     * Prints tabs for files list actions
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     * @author Adrian Lang <mail@adrianlang.de>
     *
     * @param string $selected_tab - opened tab
     */
    public static function showFiles($selected_tab = '')
    {
        global $lang;
        $tabs = [];
        foreach (
            [
                'files' => 'mediaselect',
                'upload' => 'media_uploadtab',
                'search' => 'media_searchtab'
            ] as $tab => $caption
        ) {
            $tabs[$tab] = [
                'href'    => ManagerUrl::get(['tab_files' => $tab], '&'),
                'caption' => $lang[$caption]
            ];
        }

        html_tabs($tabs, $selected_tab);
    }

    /**
     * Prints tabs for files details actions
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     * @param string $image filename of the current image
     * @param string $selected_tab opened tab
     */
    public static function showDetails($image, $selected_tab = '')
    {
        global $lang, $conf;

        $tabs = [];
        $tabs['view'] = [
            'href'    => ManagerUrl::get(['tab_details' => 'view'], '&'),
            'caption' => $lang['media_viewtab']
        ];

        [, $mime] = mimetype($image);
        if ($mime == 'image/jpeg' && file_exists(mediaFN($image))) {
            $tabs['edit'] = [
                'href'    => ManagerUrl::get(['tab_details' => 'edit'], '&'),
                'caption' => $lang['media_edittab']
            ];
        }
        if ($conf['mediarevisions']) {
            $tabs['history'] = [
                'href'    => ManagerUrl::get(['tab_details' => 'history'], '&'),
                'caption' => $lang['media_historytab']
            ];
        }

        html_tabs($tabs, $selected_tab);
    }
}
