<?php

namespace dokuwiki\Template;

/**
 * Texts of the template
 */
class TemplateLanguage
{
    /**
     * tpl_getLang($id)
     *
     * use this function to access template language variables
     *
     * @param string $id key of language string
     * @return string
     */
    public static function get($id)
    {
        static $lang = [];

        if (count($lang) === 0) {
            global $conf, $config_cascade; // definitely don't invoke "global $lang"

            $path = TemplatePaths::getDirectory() . 'lang/';

            $lang = [];

            // don't include once
            @include($path . 'en/lang.php');
            foreach ($config_cascade['lang']['template'] as $config_file) {
                if (file_exists($config_file . $conf['template'] . '/en/lang.php')) {
                    include($config_file . $conf['template'] . '/en/lang.php');
                }
            }

            if ($conf['lang'] != 'en') {
                @include($path . $conf['lang'] . '/lang.php');
                foreach ($config_cascade['lang']['template'] as $config_file) {
                    if (file_exists($config_file . $conf['template'] . '/' . $conf['lang'] . '/lang.php')) {
                        include($config_file . $conf['template'] . '/' . $conf['lang'] . '/lang.php');
                    }
                }
            }
        }
        return $lang[$id] ?? '';
    }

    /**
     * Retrieve a language dependent file and pass to xhtml renderer for display
     * template equivalent of p_locale_xhtml()
     *
     * @param string $id id of language dependent wiki page
     * @return  string     parsed contents of the wiki page in xhtml format
     */
    public static function getText($id)
    {
        // template locale files are assets authored in DokuWiki syntax; render
        // them as 'dw' regardless of the configured wiki syntax preference
        return p_cached_output(self::getFile($id), 'xhtml', '', 'dw');
    }

    /**
     * Prepends appropriate path for a language dependent filename
     *
     * @param string $id id of localized text
     * @return string wiki text
     */
    public static function getFile($id)
    {
        $path = TemplatePaths::getDirectory() . 'lang/';
        global $conf;
        $file = DOKU_CONF . 'template_lang/' . $conf['template'] . '/' . $conf['lang'] . '/' . $id . '.txt';
        if (!file_exists($file)) {
            $file = $path . $conf['lang'] . '/' . $id . '.txt';
            if (!file_exists($file)) {
                //fall back to english
                $file = $path . 'en/' . $id . '.txt';
            }
        }
        return $file;
    }
}
