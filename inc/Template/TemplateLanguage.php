<?php

namespace dokuwiki\Template;

/**
 * Texts of the template
 */
class TemplateLanguage
{
    /**
     * @param string[] $configDirs
     */
    public function __construct(
        private readonly TemplatePaths $paths,
        private readonly string $template,
        private readonly string $language,
        private readonly array $configDirs
    ) {
    }

    public static function fromConfig(): self
    {
        global $conf, $config_cascade;

        return new self(
            TemplatePaths::fromConfig(),
            $conf['template'],
            $conf['lang'],
            $config_cascade['lang']['template'] ?? []
        );
    }

    /**
     * tpl_getLang($id)
     *
     * use this function to access template language variables
     *
     * @param string $id key of language string
     * @return string
     */
    public function get($id)
    {
        static $lang = [];

        if (count($lang) === 0) {
            $path = $this->paths->getDirectory() . 'lang/';

            $lang = [];

            // don't include once
            @include($path . 'en/lang.php');
            foreach ($this->configDirs as $config_file) {
                if (file_exists($config_file . $this->template . '/en/lang.php')) {
                    include($config_file . $this->template . '/en/lang.php');
                }
            }

            if ($this->language != 'en') {
                @include($path . $this->language . '/lang.php');
                foreach ($this->configDirs as $config_file) {
                    if (file_exists($config_file . $this->template . '/' . $this->language . '/lang.php')) {
                        include($config_file . $this->template . '/' . $this->language . '/lang.php');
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
    public function getText($id)
    {
        // template locale files are assets authored in DokuWiki syntax; render
        // them as 'dw' regardless of the configured wiki syntax preference
        return p_cached_output($this->getFile($id), 'xhtml', '', 'dw');
    }

    /**
     * Prepends appropriate path for a language dependent filename
     *
     * @param string $id id of localized text
     * @return string wiki text
     */
    public function getFile($id)
    {
        $path = $this->paths->getDirectory() . 'lang/';
        $file = DOKU_CONF . 'template_lang/' . $this->template . '/' . $this->language . '/' . $id . '.txt';
        if (!file_exists($file)) {
            $file = $path . $this->language . '/' . $id . '.txt';
            if (!file_exists($file)) {
                //fall back to english
                $file = $path . 'en/' . $id . '.txt';
            }
        }
        return $file;
    }
}
