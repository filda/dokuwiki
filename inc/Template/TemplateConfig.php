<?php

namespace dokuwiki\Template;

/**
 * Settings of the template
 */
class TemplateConfig
{
    /**
     * tpl_getConf($id)
     *
     * use this function to access template configuration variables
     *
     * @param string $id name of the value to access
     * @param mixed $notset what to return if the setting is not available
     * @return mixed
     */
    public static function get($id, $notset = false)
    {
        global $conf;
        static $tpl_configloaded = false;

        $tpl = $conf['template'];

        if (!$tpl_configloaded) {
            $tconf = self::load();
            if ($tconf !== false) {
                foreach ($tconf as $key => $value) {
                    if (isset($conf['tpl'][$tpl][$key])) continue;
                    $conf['tpl'][$tpl][$key] = $value;
                }
                $tpl_configloaded = true;
            }
        }

        return $conf['tpl'][$tpl][$id] ?? $notset;
    }

    /**
     * tpl_loadConfig()
     *
     * reads all template configuration variables
     * this function is automatically called by tpl_getConf()
     *
     * @return false|array
     */
    public static function load()
    {

        $file = TemplatePaths::fromConfig()->getDirectory() . '/conf/default.php';
        $conf = [];

        if (!file_exists($file)) return false;

        // load default config file
        include($file);

        return $conf;
    }
}
