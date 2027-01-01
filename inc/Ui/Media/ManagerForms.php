<?php

namespace dokuwiki\Ui\Media;

use JpegMeta;
use dokuwiki\Form\Form;
use dokuwiki\Input\Input;

/**
 * Forms of the media manager
 */
class ManagerForms
{
    public function __construct(
        private readonly Input $input,
        private readonly ManagerUrl $url,
        private readonly bool $keepRevisions
    ) {
    }

    public static function fromRequest(): self
    {
        /** @var Input $INPUT */
        global $INPUT, $conf;

        return new self($INPUT, ManagerUrl::fromRequest(), (bool)$conf['mediarevisions']);
    }

    /**
     * Display the form to edit image meta data
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @param string $id media id
     * @param int $auth permission level
     * @return bool
     */
    public function showMeta($id, $auth)
    {
        global $lang;

        if ($auth < AUTH_UPLOAD) {
            echo '<div class="nothing">' . $lang['media_perm_upload'] . '</div>' . DOKU_LF;
            return false;
        }

        // load the field descriptions
        static $fields = null;
        if ($fields === null) {
            $config_files = getConfigFiles('mediameta');
            foreach ($config_files as $config_file) {
                if (file_exists($config_file)) include($config_file);
            }
        }

        $src = mediaFN($id);

        // output
        $form = new Form([
                'action' => $this->url->get(['tab_details' => 'view'], '&'),
                'class' => 'meta'
        ]);
        $form->addTagOpen('div')->addClass('no');
        $form->setHiddenField('img', $id);
        $form->setHiddenField('mediado', 'save');
        foreach ($fields as $key => $field) {
            // get current value
            if (empty($field[0])) continue;
            $tags = [$field[0]];
            if (isset($field[3]) && is_array($field[3])) $tags = array_merge($tags, $field[3]);
            $value = tpl_img_getTag($tags, '', $src);
            $value = cleanText($value);

            // prepare attributes
            $p = [
                'class' => 'edit',
                'id'    => 'meta__' . $key,
                'name'  => 'meta[' . $field[0] . ']'
            ];

            $form->addTagOpen('div')->addClass('row');
            if ($field[2] == 'text') {
                $form->addTextInput(
                    $p['name'],
                    ($lang[$field[1]] ?: $field[1] . ':')
                )->id($p['id'])->addClass($p['class'])->val($value);
            } else {
                $form->addTextarea($p['name'], $lang[$field[1]])->id($p['id'])
                    ->val(formText($value))
                    ->addClass($p['class'])
                    ->attr('rows', '6')->attr('cols', '50');
            }
            $form->addTagClose('div');
        }
        $form->addTagOpen('div')->addClass('buttons');
        $form->addButton('mediado[save]', $lang['btn_save'])->attr('type', 'submit')
            ->attrs(['accesskey' => 's']);
        $form->addTagClose('div');

        $form->addTagClose('div');
        echo $form->toHTML();
        return true;
    }

    /**
     * Prints mediafile action buttons
     *
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @param string     $image media id
     * @param int        $auth  permission level
     * @param int|string $rev   revision timestamp, or empty string
     */
    public function showPreviewButtons($image, $auth, $rev = '')
    {
        global $lang;

        echo '<ul class="actions">';

        if ($auth >= AUTH_DELETE && !$rev && file_exists(mediaFN($image))) {
            // delete button
            $form = new Form([
                'id' => 'mediamanager__btn_delete',
                'action' => $this->url->get(['delete' => $image], '&'),
            ]);
            $form->addTagOpen('div')->addClass('no');
            $form->addButton('', $lang['btn_delete'])->attr('type', 'submit');
            $form->addTagClose('div');
            echo '<li>';
            echo $form->toHTML();
            echo '</li>';
        }

        $auth_ow = (($this->keepRevisions) ? AUTH_UPLOAD : AUTH_DELETE);
        if ($auth >= $auth_ow && !$rev) {
            // upload new version button
            $form = new Form([
                'id' => 'mediamanager__btn_update',
                'action' => $this->url->get(['image' => $image, 'mediado' => 'update'], '&'),
            ]);
            $form->addTagOpen('div')->addClass('no');
            $form->addButton('', $lang['media_update'])->attr('type', 'submit');
            $form->addTagClose('div');
            echo '<li>';
            echo $form->toHTML();
            echo '</li>';
        }

        if ($auth >= AUTH_UPLOAD && $rev && $this->keepRevisions && file_exists(mediaFN($image, $rev))) {
            // restore button
            $form = new Form([
                'id' => 'mediamanager__btn_restore',
                'action' => $this->url->get(['image' => $image], '&'),
            ]);
            $form->addTagOpen('div')->addClass('no');
            $form->setHiddenField('mediado', 'restore');
            $form->setHiddenField('rev', $rev);
            $form->addButton('', $lang['media_restore'])->attr('type', 'submit');
            $form->addTagClose('div');
            echo '<li>';
            echo $form->toHTML();
            echo '</li>';
        }

        echo '</ul>';
    }

    /**
     * Print the media upload form if permissions are correct
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @param string $ns
     * @param int    $auth permission level
     * @param bool  $fullscreen
     */
    public function showUpload($ns, $auth, $fullscreen = false)
    {
        global $lang;

        if ($auth < AUTH_UPLOAD) {
            echo '<div class="nothing">' . $lang['media_perm_upload'] . '</div>' . NL;
            return;
        }
        $auth_ow = (($this->keepRevisions) ? AUTH_UPLOAD : AUTH_DELETE);

        $update = false;
        $id = '';
        if ($auth >= $auth_ow && $fullscreen && $this->input->str('mediado') == 'update') {
            $update = true;
            $id = cleanID($this->input->str('image'));
        }

        // The default HTML upload form
        $form = new Form([
            'id' => 'dw__upload',
            'enctype' => 'multipart/form-data',
            'action' => ($fullscreen)
                        ? $this->url->get(['tab_files' => 'files', 'tab_details' => 'view'], '&')
                        : DOKU_BASE . 'lib/exe/mediamanager.php',
        ]);
        $form->addTagOpen('div')->addClass('no');
        $form->setHiddenField('ns', hsc($ns));  // FIXME hsc required?
        $form->addTagOpen('p');
        $form->addTextInput('upload', $lang['txt_upload'])->id('upload__file')
                ->attrs(['type' => 'file']);
        $form->addTagClose('p');
        $form->addTagOpen('p');
        $form->addTextInput('mediaid', $lang['txt_filename'])->id('upload__name')
                ->val(noNS($id));
        $form->addButton('', $lang['btn_upload'])->attr('type', 'submit');
        $form->addTagClose('p');
        if ($auth >= $auth_ow) {
            $form->addTagOpen('p');
            $attrs = [];
            if ($update) $attrs['checked'] = 'checked';
            $form->addCheckbox('ow', $lang['txt_overwrt'])->id('dw__ow')->val('1')
                ->addClass('check')->attrs($attrs);
            $form->addTagClose('p');
        }
        $form->addTagClose('div');

        if (!$fullscreen) {
            echo '<div class="upload">' . $lang['mediaupload'] . '</div>' . DOKU_LF;
        } else {
            echo DOKU_LF;
        }

        echo '<div id="mediamanager__uploader">' . DOKU_LF;
        echo $form->toHTML('Upload');
        echo '</div>' . DOKU_LF;

        echo '<p class="maxsize">';
        printf($lang['maxuploadsize'], filesize_h(self::getUploadSize()));
        echo ' <a class="allowedmime" href="#">' . $lang['allowedmime'] . '</a>';
        echo ' <span>' . implode(', ', array_keys(getMimeTypes())) . '</span>';
        echo '</p>' . DOKU_LF;
    }

    /**
     * Returns the size uploaded files may have
     *
     * This uses a conservative approach using the lowest number found
     * in any of the limiting ini settings
     *
     * @returns int size in bytes
     */
    public static function getUploadSize()
    {
        $okay = 0;

        $post = php_to_byte(@ini_get('post_max_size'));
        $suho = php_to_byte(@ini_get('suhosin.post.max_value_length'));
        $upld = php_to_byte(@ini_get('upload_max_filesize'));

        if ($post && ($post < $okay || $okay === 0)) $okay = $post;
        if ($suho && ($suho < $okay || $okay == 0)) $okay = $suho;
        if ($upld && ($upld < $okay || $okay == 0)) return $upld;

        return $okay;
    }

    /**
     * Print the search field form
     *
     * @author Tobias Sarnowski <sarnowski@cosmocode.de>
     * @author Kate Arzamastseva <pshns@ukr.net>
     *
     * @param string $ns
     * @param string $query
     * @param bool $fullscreen
     */
    public function showSearch($ns, $query = '', $fullscreen = false)
    {
        global $lang;

        // In popup mode the search reloads the whole page, so the parameters the
        // opening editor or plugin relies on (edid, onselect - see media.js) have to
        // be carried over in the action URL or they would be lost after a search.
        $action = DOKU_BASE . 'lib/exe/mediamanager.php';
        $keep = array_filter(['edid' => $this->input->str('edid'), 'onselect' => $this->input->str('onselect')]);
        if ($keep) {
            $action .= '?' . buildURLparams($keep, '&');
        }

        // The default HTML search form
        $form = new Form([
            'id'     => 'dw__mediasearch',
            'action' => ($fullscreen)
                        ? $this->url->get([], '&')
                        : $action,
        ]);
        $form->addTagOpen('div')->addClass('no');
        $form->setHiddenField('ns', $ns);
        $form->setHiddenField($fullscreen ? 'mediado' : 'do', 'searchlist');

        $form->addTagOpen('p');
        $form->addTextInput('q', $lang['searchmedia'])
                ->attr('title', sprintf($lang['searchmedia_in'], hsc($ns) . ':*'))
                ->val($query);
        $form->addHTML(' ');
        $form->addButton('', $lang['btn_search'])->attr('type', 'submit');
        $form->addTagClose('p');
        $form->addTagClose('div');
        echo $form->toHTML('SearchMedia');
    }
}
