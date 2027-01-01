<?php

namespace dokuwiki\Ui\Media;

use dokuwiki\Form\Form;

/**
 * Tabs of the media manager with the list of files
 */
class FileTabs
{
    /**
     * Prints options for the tab that displays a list of all files
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     */
    public static function showOptions()
    {
        global $lang;
        global $INPUT;
        global $ID;

        $form = new Form([
                'method' => 'get',
                'action' => wl($ID),
                'class' => 'options'
        ]);
        $form->addTagOpen('div')->addClass('no');
        $form->setHiddenField('sectok', null);
        $media_manager_params = ManagerUrl::get([], '', false, true);
        foreach ($media_manager_params as $pKey => $pVal) {
            $form->setHiddenField($pKey, $pVal);
        }
        if ($INPUT->has('q')) {
            $form->setHiddenField('q', $INPUT->str('q'));
        }
        $form->addHTML('<ul>' . NL);
        foreach (
            [
                'list' => ['listType', ['thumbs', 'rows']],
                'sort' => ['sortBy', ['name', 'date']]
            ] as $group => $content
        ) {
            $checked = "_media_get_{$group}_type";
            $checked = $checked();

            $form->addHTML('<li class="' . $content[0] . '">');
            foreach ($content[1] as $option) {
                $attrs = [];
                if ($checked == $option) {
                    $attrs['checked'] = 'checked';
                }
                $radio = $form->addRadioButton(
                    $group . '_dwmedia',
                    $lang['media_' . $group . '_' . $option]
                )->val($option)->id($content[0] . '__' . $option)->addClass($option);
                $radio->attrs($attrs);
            }
            $form->addHTML('</li>' . NL);
        }
        $form->addHTML('<li>');
        $form->addButton('', $lang['btn_apply'])->attr('type', 'submit');
        $form->addHTML('</li>' . NL);
        $form->addHTML('</ul>' . NL);
        $form->addTagClose('div');
        echo $form->toHTML();
    }

    /**
     * Prints tab that displays a list of all files
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @param string    $ns
     * @param null|int  $auth permission level
     * @param string    $jump item id
     */
    public static function showFiles($ns, $auth = null, $jump = '')
    {
        global $lang;
        if (is_null($auth)) $auth = auth_quickaclcheck("$ns:*");

        if ($auth < AUTH_READ) {
            echo '<div class="nothing">' . $lang['media_perm_read'] . '</div>' . NL;
        } else {
            FileList::show($ns, $auth, $jump, true, DisplaySettings::getSortType());
        }
    }

    /**
     * Prints tab that displays uploading form
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @param string   $ns
     * @param null|int $auth permission level
     * @param string   $jump item id
     */
    public static function showUpload($ns, $auth = null, $jump = '')
    {
        global $lang;
        if (is_null($auth)) $auth = auth_quickaclcheck("$ns:*");

        echo '<div class="upload">' . NL;
        if ($auth >= AUTH_UPLOAD) {
            echo '<p>' . $lang['mediaupload'] . '</p>';
        }
        ManagerForms::showUpload($ns, $auth, true);
        echo '</div>' . NL;
    }

    /**
     * Prints tab that displays search form
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @param string $ns
     * @param null|int $auth permission level
     */
    public static function showSearch($ns, $auth = null)
    {
        global $INPUT;

        $do = $INPUT->str('mediado');
        $query = $INPUT->str('q');
        echo '<div class="search">' . NL;

        ManagerForms::showSearch($ns, $query, true);
        if ($do == 'searchlist' || $query) {
            FileList::search($query, $ns, $auth, true, DisplaySettings::getSortType());
        }
        echo '</div>' . NL;
    }
}
