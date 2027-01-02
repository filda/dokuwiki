<?php

namespace dokuwiki\Template;

/**
 * Images, icons and included files that the user can replace
 */
class TemplateResources
{
    /**
     * @param array<string, string[]> $configFiles
     */
    public function __construct(private readonly TemplatePaths $paths, private readonly array $configFiles)
    {
    }

    public static function fromConfig(): self
    {
        global $config_cascade;

        return new self(TemplatePaths::fromConfig(), $config_cascade['main']);
    }

    /**
     * Tries to find a ressource file in the given locations.
     *
     * If a given location starts with a colon it is assumed to be a media
     * file, otherwise it is assumed to be relative to the current template
     *
     * @param string[] $search locations to look at
     * @param bool $abs if to use absolute URL
     * @param array    &$imginfo filled with getimagesize()
     * @param bool $fallback use fallback image if target isn't found or return 'false' if potential
     *                                false result is required
     * @return string
     *
     * @author Andreas  Gohr <andi@splitbrain.org>
     */
    public function getUrl($search, $abs = false, &$imginfo = null, $fallback = true)
    {
        $img = '';
        $file = '';
        $ismedia = false;
        // loop through candidates until a match was found:
        foreach ($search as $img) {
            if (str_starts_with($img, ':')) {
                $file = mediaFN($img);
                $ismedia = true;
            } else {
                $file = $this->paths->getDirectory() . $img;
                $ismedia = false;
            }

            if (file_exists($file)) break;
        }

        // manage non existing target
        if (!file_exists($file)) {
            // give result for fallback image
            if ($fallback) {
                $file = DOKU_INC . 'lib/images/blank.gif';
                // stop process if false result is required (if $fallback is false)
            } else {
                return false;
            }
        }

        // fetch image data if requested
        if (!is_null($imginfo)) {
            $imginfo = getimagesize($file);
        }

        // build URL
        if ($ismedia) {
            $url = ml($img, '', true, '', $abs);
        } else {
            $url = $this->paths->getUrl() . $img;
            if ($abs) $url = DOKU_URL . substr($url, strlen(DOKU_REL));
        }

        return $url;
    }

    /**
     * PHP include a file
     *
     * either from the conf directory if it exists, otherwise use
     * file in the template's root directory.
     *
     * The function honours config cascade settings and looks for the given
     * file next to the ´main´ config files, in the order protected, local,
     * default.
     *
     * Note: no escaping or sanity checking is done here. Never pass user input
     * to this function!
     *
     * @param string $file
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     * @author Anika Henke <anika@selfthinker.org>
     */
    public function includeFile($file)
    {
        foreach (['protected', 'local', 'default'] as $config_group) {
            if (empty($this->configFiles[$config_group])) continue;
            foreach ($this->configFiles[$config_group] as $conf_file) {
                $dir = dirname($conf_file);
                if (file_exists("$dir/$file")) {
                    include("$dir/$file");
                    return;
                }
            }
        }

        // still here? try the template dir
        $file = $this->paths->getDirectory() . $file;
        if (file_exists($file)) {
            include($file);
        }
    }

    /**
     * Returns <link> tag for various icon types (favicon|mobile|generic)
     *
     * @param array $types - list of icon types to display (favicon|mobile|generic)
     * @return string
     *
     * @author Anika Henke <anika@selfthinker.org>
     */
    public function getIconTags($types = ['favicon'])
    {
        $return = '';

        foreach ($types as $type) {
            switch ($type) {
                case 'favicon':
                    $look = [':wiki:favicon.ico', ':favicon.ico', 'images/favicon.ico'];
                    $return .= '<link rel="shortcut icon" href="' . $this->getUrl($look) . '" />' . NL;
                    break;
                case 'mobile':
                    $look = [':wiki:apple-touch-icon.png', ':apple-touch-icon.png', 'images/apple-touch-icon.png'];
                    $return .= '<link rel="apple-touch-icon" href="' . $this->getUrl($look) . '" />' . NL;
                    break;
                case 'generic':
                    // ideal world solution, which doesn't work in any browser yet
                    $look = [':wiki:favicon.svg', ':favicon.svg', 'images/favicon.svg'];
                    $return .= '<link rel="icon" href="' . $this->getUrl($look) . '" type="image/svg+xml" />' . NL;
                    break;
            }
        }

        return $return;
    }
}
