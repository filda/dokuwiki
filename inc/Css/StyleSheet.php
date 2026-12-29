<?php

namespace dokuwiki\Css;

use dokuwiki\Cache\Cache;
use dokuwiki\Extension\Event;
use dokuwiki\StyleUtils;

/**
 * Builds and sends the stylesheet of the wiki, see lib/exe/css.php
 */
class StyleSheet
{
    /**
     * Output all needed Styles
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function out()
    {
        global $conf;
        global $lang;
        global $config_cascade;
        global $INPUT;

        if ($INPUT->str('s') == 'feed') {
            $mediatypes = ['feed'];
            $type = 'feed';
        } else {
            $mediatypes = ['screen', 'all', 'print', 'speech'];
            $type = '';
        }

        // decide from where to get the template
        $tpl = trim(preg_replace('/[^\w-]+/', '', $INPUT->str('t')));
        if (!$tpl) {
            $tpl = $conf['template'];
        }

        // load style.ini
        $styleUtil = new StyleUtils($tpl, $INPUT->bool('preview'));
        $styleini = $styleUtil->cssStyleini();

        // cache influencers
        $tplinc = tpl_incdir($tpl);
        $cache_files = getConfigFiles('main');
        $cache_files[] = $tplinc . 'style.ini';
        $cache_files[] = DOKU_CONF . "tpl/$tpl/style.ini";
        $cache_files = array_merge($cache_files, glob(__DIR__ . '/*.php'));
        if ($INPUT->bool('preview')) {
            $cache_files[] = $conf['cachedir'] . '/preview.ini';
        }

        // Array of needed files and their web locations, the latter ones
        // are needed to fix relative paths in the stylesheets
        $media_files = [];
        foreach ($mediatypes as $mediatype) {
            $files = [];

            // load core styles
            $files[DOKU_INC . 'lib/styles/' . $mediatype . '.css'] = DOKU_BASE . 'lib/styles/';

            // load jQuery-UI theme
            if ($mediatype == 'screen') {
                $files[DOKU_INC . 'lib/scripts/jquery/jquery-ui-theme/smoothness.css'] =
                    DOKU_BASE . 'lib/scripts/jquery/jquery-ui-theme/';
            }
            // load plugin styles
            $files = array_merge($files, $this->pluginStyles($mediatype));
            // load template styles
            if (isset($styleini['stylesheets'][$mediatype])) {
                $files = array_merge($files, $styleini['stylesheets'][$mediatype]);
            }
            // load user styles
            if (isset($config_cascade['userstyle'][$mediatype]) && is_array($config_cascade['userstyle'][$mediatype])) {
                foreach ($config_cascade['userstyle'][$mediatype] as $userstyle) {
                    $files[$userstyle] = DOKU_BASE;
                }
            }

            // Let plugins decide to either put more styles here or to remove some
            $media_files[$mediatype] = $this->fileWrapper($mediatype, $files);
            $CSSEvt = new Event('CSS_STYLES_INCLUDED', $media_files[$mediatype]);

            // Make it preventable.
            if ($CSSEvt->advise_before()) {
                $cache_files = array_merge($cache_files, array_keys($media_files[$mediatype]['files']));
            } else {
                // unset if prevented. Nothing will be printed for this mediatype.
                unset($media_files[$mediatype]);
            }

            // finish event.
            $CSSEvt->advise_after();
        }

        // The generated script depends on some dynamic options
        $cache = new Cache(
            'styles' .
            $INPUT->bool('preview') .
            DOKU_BASE .
            $tpl .
            $type,
            '.css'
        );
        $cache->setEvent('CSS_CACHE_USE');

        // check cache age & handle conditional request
        // This may exit if a cache can be used
        $cache_ok = $cache->useCache(['files' => $cache_files]);
        http_cached($cache->cache, $cache_ok);

        // start output buffering
        ob_start();

        // Fire CSS_STYLES_INCLUDED for one last time to let the
        // plugins decide whether to include the DW default styles.
        // This can be done by preventing the Default.
        $media_files['DW_DEFAULT'] = $this->fileWrapper('DW_DEFAULT');
        Event::createAndTrigger('CSS_STYLES_INCLUDED', $media_files['DW_DEFAULT'], $this->defaultStyles(...));

        // build the stylesheet
        foreach ($mediatypes as $mediatype) {
            // Check if there is a wrapper set for this type.
            if (!isset($media_files[$mediatype])) {
                continue;
            }

            $cssData = $media_files[$mediatype];

            // Print the styles.
            echo NL;
            if ($cssData['encapsulate'] === true) {
                echo $cssData['encapsulationPrefix'] . ' {';
            }
            echo '/* START ' . $cssData['mediatype'] . ' styles */' . NL;

            // load files
            foreach ($cssData['files'] as $file => $location) {
                $display = str_replace(fullpath(DOKU_INC), '', fullpath($file));
                echo "\n/* XXXXXXXXX $display XXXXXXXXX */\n";
                echo (new CssFile($file))->load($location);
            }

            echo NL;
            if ($cssData['encapsulate'] === true) {
                echo '} /* /@media ';
            } else {
                echo '/*';
            }
            echo ' END ' . $cssData['mediatype'] . ' styles */' . NL;
        }

        // end output buffering and get contents
        $css = ob_get_contents();
        ob_end_clean();

        // strip any source maps
        stripsourcemaps($css);

        // apply style replacements
        $css = (new LessCompiler())->applyStyle($css, $styleini['replacements']);

        // parse less
        $css = (new LessCompiler())->parseLess($css);

        // compress whitespace and comments
        if ($conf['compress']) {
            $css = (new Compressor())->compress($css);
        }

        // embed small images right into the stylesheet
        if ($conf['cssdatauri']) {
            $base = preg_quote(DOKU_BASE, '#');
            $css = preg_replace_callback('#(url\([ \'"]*)(' . $base . ')(.*?(?:\.(png|gif)))#i', $this->dataUri(...), $css);
        }

        http_cached_finish($cache->cache, $css);
    }

    /**
     * Wrapper for the files, content and mediatype for the event CSS_STYLES_INCLUDED
     *
     * @param string $mediatype type ofthe current media files/content set
     * @param array $files set of files that define the current mediatype
     * @return array
     *
     * @author Gerry Weißbach <gerry.w@gammaproduction.de>
     */
    protected function fileWrapper($mediatype, $files = [])
    {
        return [
            'files' => $files,
            'mediatype' => $mediatype,
            'encapsulate' => $mediatype != 'all',
            'encapsulationPrefix' => '@media ' . $mediatype
        ];
    }

    /**
     * Prints the @media encapsulated default styles of DokuWiki
     *
     * This function is being called by a CSS_STYLES_INCLUDED event
     * The event can be distinguished by the mediatype which is:
     *   DW_DEFAULT
     *
     * @author Gerry Weißbach <gerry.w@gammaproduction.de>
     */
    protected function defaultStyles()
    {
        // print the default classes for interwiki links and file downloads
        echo '@media screen {';
        $this->interwiki();
        $this->fileTypes();
        echo '}';
    }

    /**
     * Prints classes for interwikilinks
     *
     * Interwiki links have two classes: 'interwiki' and 'iw_$name>' where
     * $name is the identifier given in the config. All Interwiki links get
     * an default style with a default icon. If a special icon is available
     * for an interwiki URL it is set in it's own class. Both classes can be
     * overwritten in the template or userstyles.
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    protected function interwiki()
    {

        // default style
        echo 'a.interwiki {';
        echo ' background: transparent url(' . DOKU_BASE . 'lib/images/interwiki.svg) 0 0 no-repeat;';
        echo ' background-size: 1.2em;';
        echo ' padding: 0 0 0 1.4em;';
        echo '}';

        // additional styles when icon available
        $iwlinks = getInterwiki();
        foreach (array_keys($iwlinks) as $iw) {
            $class = preg_replace('/[^_\-a-z0-9]+/i', '_', $iw);
            foreach (['svg', 'png', 'gif'] as $ext) {
                $file = 'lib/images/interwiki/' . $iw . '.' . $ext;

                if (file_exists(DOKU_INC . $file)) {
                    echo "a.iw_$class {";
                    echo '  background-image: url(' . DOKU_BASE . $file . ')';
                    echo '}';
                    break;
                }
            }
        }
    }

    /**
     * Prints classes for file download links
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    protected function fileTypes()
    {

        // default style
        echo '.mediafile {';
        echo ' background: transparent url(' . DOKU_BASE . 'lib/images/fileicons/svg/file.svg) 0px 1px no-repeat;';
        echo ' background-size: 1.2em;';
        echo ' padding-left: 1.5em;';
        echo '}';

        // additional styles when icon available
        // scan directory for all icons
        $exts = [];
        if ($dh = opendir(DOKU_INC . 'lib/images/fileicons/svg')) {
            while (false !== ($file = readdir($dh))) {
                if (preg_match('/(.*?)\.svg$/i', $file, $match)) {
                    $exts[] = strtolower($match[1]);
                }
            }
            closedir($dh);
        }
        foreach ($exts as $ext) {
            $class = preg_replace('/[^_\-a-z0-9]+/', '_', $ext);
            echo ".mf_$class {";
            echo '  background-image: url(' . DOKU_BASE . 'lib/images/fileicons/svg/' . $ext . '.svg)';
            echo '}';
        }
    }

    /**
     * Convert local image URLs to data URLs if the filesize is small
     *
     * Callback for preg_replace_callback
     *
     * @param array $match
     * @return string
     */
    protected function dataUri($match)
    {
        global $conf;

        $pre = unslash($match[1]);
        $base = unslash($match[2]);
        $url = unslash($match[3]);
        $ext = unslash($match[4]);

        $local = DOKU_INC . $url;
        $size = @filesize($local);
        if ($size && $size < $conf['cssdatauri']) {
            $data = base64_encode(file_get_contents($local));
        }
        if (!empty($data)) {
            $url = 'data:image/' . $ext . ';base64,' . $data;
        } else {
            $url = $base . $url;
        }
        return $pre . $url;
    }

    /**
     * Returns a list of possible Plugin Styles (no existance check here)
     *
     * @param string $mediatype
     * @return array
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    protected function pluginStyles($mediatype = 'screen')
    {
        $list = [];
        $plugins = plugin_list();
        foreach ($plugins as $p) {
            $list[DOKU_PLUGIN . "$p/$mediatype.css"] = DOKU_BASE . "lib/plugins/$p/";
            $list[DOKU_PLUGIN . "$p/$mediatype.less"] = DOKU_BASE . "lib/plugins/$p/";
            // alternative for screen.css
            if ($mediatype == 'screen') {
                $list[DOKU_PLUGIN . "$p/style.css"] = DOKU_BASE . "lib/plugins/$p/";
                $list[DOKU_PLUGIN . "$p/style.less"] = DOKU_BASE . "lib/plugins/$p/";
            }
        }
        return $list;
    }
}
