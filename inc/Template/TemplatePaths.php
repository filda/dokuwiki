<?php

namespace dokuwiki\Template;

/**
 * Where the files of the template are
 */
class TemplatePaths
{
    public function __construct(private readonly string $template)
    {
    }

    public static function fromConfig(): self
    {
        global $conf;

        return new self($conf['template']);
    }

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
    public function getFile($file)
    {
        if (@is_readable(DOKU_INC . 'lib/tpl/' . $this->template . '/' . $file))
            return DOKU_INC . 'lib/tpl/' . $this->template . '/' . $file;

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
    public function getDirectory($tpl = '')
    {
        if (!$tpl) $tpl = $this->template;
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
    public function getUrl($tpl = '')
    {
        if (!$tpl) $tpl = $this->template;
        return DOKU_BASE . 'lib/tpl/' . $tpl . '/';
    }
}
