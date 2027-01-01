<?php

namespace dokuwiki\Template;

/**
 * Where the files of the template are
 */
class TemplatePaths
{
    /**
     * Access a template file
     *
     * Returns the path to the given file inside the current template, uses
     * default template if the custom version doesn't exist.
     *
     * @param string $file
     * @return string
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function getFile($file)
    {
        global $conf;

        if (@is_readable(DOKU_INC . 'lib/tpl/' . $conf['template'] . '/' . $file))
            return DOKU_INC . 'lib/tpl/' . $conf['template'] . '/' . $file;

        return DOKU_INC . 'lib/tpl/dokuwiki/' . $file;
    }

    /**
     * Convenience function to access template dir from local FS
     *
     * This replaces the deprecated DOKU_TPLINC constant
     *
     * @param string $tpl The template to use, default to current one
     * @return string
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function getDirectory($tpl = '')
    {
        global $conf;
        if (!$tpl) $tpl = $conf['template'];
        return DOKU_INC . 'lib/tpl/' . $tpl . '/';
    }

    /**
     * Convenience function to access template dir from web
     *
     * This replaces the deprecated DOKU_TPL constant
     *
     * @param string $tpl The template to use, default to current one
     * @return string
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function getUrl($tpl = '')
    {
        global $conf;
        if (!$tpl) $tpl = $conf['template'];
        return DOKU_BASE . 'lib/tpl/' . $tpl . '/';
    }
}
