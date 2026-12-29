<?php

namespace dokuwiki\Config;

/**
 * The default, local and protected config files
 */
class ConfigCascade
{
    /**
     * Retrieve the requested configuration information
     *
     * @author Chris Smith <chris@jalakai.co.uk>
     *
     * @param  string   $type     the configuration settings to be read, must correspond to a key/array in
     *                            $config_cascade
     * @param  callback $fn       the function used to process the configuration file into an array
     * @param  array    $params   optional additional params to pass to the callback
     * @param  callback $combine  the function used to combine arrays of values read from different configuration files;
     *                            the function takes two parameters,
     *                               $combined - the already read & merged configuration values
     *                               $new - array of config values from the config cascade file being currently
     *                                      processed
     *                            and returns an array of the merged configuration values.
     * @return array    configuration values
     */
    public static function retrieve($type, $fn, $params = null, $combine = 'array_merge')
    {
        global $config_cascade;

        if (!is_array($params)) $params = [];

        $combined = [];
        if (!is_array($config_cascade[$type])) {
            trigger_error('Missing config cascade for "' . $type . '"', E_USER_WARNING);
        }
        foreach (['default', 'local', 'protected'] as $config_group) {
            if (empty($config_cascade[$type][$config_group])) continue;
            foreach ($config_cascade[$type][$config_group] as $file) {
                if (file_exists($file)) {
                    $config = call_user_func_array($fn, array_merge([$file], $params));
                    $combined = $combine($combined, $config);
                }
            }
        }

        return $combined;
    }

    /**
     * Include the requested configuration information
     *
     * @author Chris Smith <chris@jalakai.co.uk>
     *
     * @param  string   $type     the configuration settings to be read, must correspond to a key/array in
     *                            $config_cascade
     * @return array              list of files, default before local before protected
     */
    public static function getFiles($type)
    {
        global $config_cascade;
        $files = [];

        if (!is_array($config_cascade[$type])) {
            trigger_error('Missing config cascade for "' . $type . '"', E_USER_WARNING);
        }
        foreach (['default', 'local', 'protected'] as $config_group) {
            if (empty($config_cascade[$type][$config_group])) continue;
            $files = array_merge($files, $config_cascade[$type][$config_group]);
        }

        return $files;
    }
}
